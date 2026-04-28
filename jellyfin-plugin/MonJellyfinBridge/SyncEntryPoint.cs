using Jellyfin.Data.Enums;
using MediaBrowser.Controller.Entities;
using MediaBrowser.Controller.Library;
using MediaBrowser.Model.Entities;
using Microsoft.Extensions.Hosting;
using Microsoft.Extensions.Logging;

namespace MonJellyfinBridge;

/// <summary>
/// Background worker that synchronizes Jellyfin users and media stats to the site.
/// </summary>
public sealed class BridgeSyncWorker : BackgroundService
{
    private readonly ILogger<BridgeSyncWorker> _logger;
    private readonly IUserManager _userManager;
    private readonly ILibraryManager _libraryManager;
    private Dictionary<string, string> _snapshot = new(StringComparer.OrdinalIgnoreCase);
    private int _tickCount = 0;

    public BridgeSyncWorker(IUserManager userManager, ILibraryManager libraryManager, ILogger<BridgeSyncWorker> logger)
    {
        _userManager = userManager;
        _libraryManager = libraryManager;
        _logger = logger;
    }

    protected override async Task ExecuteAsync(CancellationToken stoppingToken)
    {
        _snapshot = BridgeService.CaptureUsers(_userManager);

        // Initial delay to let Jellyfin finish startup.
        await Task.Delay(TimeSpan.FromSeconds(5), stoppingToken).ConfigureAwait(false);

        await TickAsync(stoppingToken).ConfigureAwait(false);

        using var timer = new PeriodicTimer(TimeSpan.FromSeconds(15));
        while (!stoppingToken.IsCancellationRequested && await timer.WaitForNextTickAsync(stoppingToken).ConfigureAwait(false))
        {
            await TickAsync(stoppingToken).ConfigureAwait(false);
        }
    }

    private async Task TickAsync(CancellationToken ct)
    {
        _tickCount++;
        var cfg = Plugin.Instance?.Configuration;
        if (cfg is null || !cfg.EnableSiteSync)
        {
            return;
        }

        var current = BridgeService.CaptureUsers(_userManager);
        _logger.LogInformation("Bridge sync tick: {UserCount} Jellyfin user(s) detected.", current.Count);

        try
        {
            await BridgeService.PostSignedToSite(cfg, "/api/plugin-sync/capacity", new
            {
                totalUsers = current.Count,
                maxUsers = Math.Max(1, cfg.MaxMembers),
                source = "plugin_poll",
            }).ConfigureAwait(false);
            _logger.LogInformation("Bridge capacity sync sent successfully.");
        }
        catch (Exception ex)
        {
            _logger.LogWarning(ex, "Bridge capacity sync failed.");
        }

        try
        {
            var job = await BridgeService.PostSignedToSiteJson(cfg, "/api/plugin-sync/provisioning/next", new
            {
                source = "plugin_poll",
            }).ConfigureAwait(false);

            var hasPending = (bool?) job["pending"] ?? false;
            if (hasPending)
            {
                var requestId = (int?) job["requestId"] ?? 0;
                var userId = (int?) job["userId"] ?? 0;
                var username = (string?) job["username"] ?? string.Empty;
                var password = (string?) job["password"] ?? string.Empty;

                var provision = await BridgeService.ProvisionJellyfinUser(_userManager, username, password).ConfigureAwait(false);
                await BridgeService.PostSignedToSite(cfg, "/api/plugin-sync/provisioning/complete", new
                {
                    requestId,
                    userId,
                    success = provision.ok,
                    jellyfinUserId = provision.jellyfinUserId,
                    error = provision.error ?? string.Empty,
                    source = "plugin_poll",
                }).ConfigureAwait(false);

                if (provision.ok)
                {
                    _logger.LogInformation("Provisioning complete for pending site user {UserId} => Jellyfin {JellyfinUserId}", userId, provision.jellyfinUserId);
                }
                else
                {
                    _logger.LogWarning("Provisioning failed for pending site user {UserId}: {Error}", userId, provision.error ?? "unknown_error");
                }
            }
        }
        catch (Exception ex)
        {
            _logger.LogWarning(ex, "Pending provisioning processing failed.");
        }

        // Push media stats on first tick and every 20th tick thereafter (≈5 min)
        if (_tickCount == 1 || _tickCount % 20 == 0)
        {
            await PushMediaStatsAsync(cfg, ct).ConfigureAwait(false);
        }

        var removed = _snapshot.Keys.Except(current.Keys, StringComparer.OrdinalIgnoreCase).ToList();
        foreach (var id in removed)
        {
            if (ct.IsCancellationRequested) return;
            var email = _snapshot[id];
            try
            {
                await BridgeService.PostSignedToSite(cfg, "/api/plugin-sync/user-deleted", new
                {
                    email,
                    jellyfinUserId = id,
                    source = "plugin_poll",
                }).ConfigureAwait(false);
                _logger.LogInformation("Bridge deletion sync sent for Jellyfin user {UserId}.", id);
            }
            catch (Exception ex)
            {
                _logger.LogWarning(ex, "Bridge deletion sync failed for Jellyfin user {UserId}.", id);
            }
        }

        foreach (var kv in current)
        {
            if (ct.IsCancellationRequested) return;
            var id = kv.Key;
            var username = kv.Value;
            if (!_snapshot.TryGetValue(id, out var oldUsername) || !string.Equals(oldUsername, username, StringComparison.OrdinalIgnoreCase))
            {
                try
                {
                    await BridgeService.PostSignedToSite(cfg, "/api/plugin-sync/user-upsert", new
                    {
                        username,
                        jellyfinUserId = id,
                        siteStatus = "approved",
                        source = "plugin_poll",
                    }).ConfigureAwait(false);
                    _logger.LogInformation("Bridge upsert sync sent for Jellyfin user {UserId}.", id);
                }
                catch (Exception ex)
                {
                    _logger.LogWarning(ex, "Bridge upsert sync failed for Jellyfin user {UserId}.", id);
                }
            }
        }

        _snapshot = current;
    }

    private async Task PushMediaStatsAsync(PluginConfiguration cfg, CancellationToken ct)
    {
        try
        {
            var movieCount = _libraryManager.GetItemsResult(new InternalItemsQuery
            {
                IncludeItemTypes = new[] { BaseItemKind.Movie },
                Recursive = true,
                IsVirtualItem = false,
                Limit = 0,
            }).TotalRecordCount;

            var seriesCount = _libraryManager.GetItemsResult(new InternalItemsQuery
            {
                IncludeItemTypes = new[] { BaseItemKind.Series },
                Recursive = true,
                IsVirtualItem = false,
                Limit = 0,
            }).TotalRecordCount;

            var episodeCount = _libraryManager.GetItemsResult(new InternalItemsQuery
            {
                IncludeItemTypes = new[] { BaseItemKind.Episode },
                Recursive = true,
                IsVirtualItem = false,
                Limit = 0,
            }).TotalRecordCount;

            var recentQuery = _libraryManager.GetItemsResult(new InternalItemsQuery
            {
                IncludeItemTypes = new[] { BaseItemKind.Movie },
                Recursive = true,
                IsVirtualItem = false,
                Limit = 12,
                OrderBy = new[] { (ItemSortBy.DateCreated, SortOrder.Descending) },
            });

            var recentMovies = recentQuery.Items.Select(m => new
            {
                name = m.Name ?? string.Empty,
                year = m.ProductionYear,
                rating = m.CommunityRating.HasValue ? (double?)Math.Round(m.CommunityRating.Value, 1) : null,
                genres = (m.Genres != null && m.Genres.Length > 0) ? m.Genres.Take(3).ToArray() : Array.Empty<string>(),
                dateAdded = m.DateCreated.ToString("yyyy-MM-dd"),
                overview = !string.IsNullOrWhiteSpace(m.Overview)
                    ? (m.Overview.Length > 200 ? m.Overview[..200] + "…" : m.Overview)
                    : string.Empty,
            }).ToList();

            await BridgeService.PostSignedToSite(cfg, "/api/plugin-sync/media-stats", new
            {
                movieCount,
                seriesCount,
                episodeCount,
                recentMovies,
                source = "plugin_poll",
            }).ConfigureAwait(false);

            _logger.LogInformation(
                "Bridge media stats synced: {MovieCount} films, {SeriesCount} séries, {EpisodeCount} épisodes.",
                movieCount, seriesCount, episodeCount);
        }
        catch (Exception ex)
        {
            _logger.LogWarning(ex, "Bridge media stats sync failed.");
        }
    }
}
