using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using System.Text.Json.Nodes;
using MediaBrowser.Controller.Library;

namespace MonJellyfinBridge;

/// <summary>
/// Utility methods for sync and user lookups, compatible with current Jellyfin packages.
/// </summary>
public static class BridgeService
{
    private static readonly HttpClient Http = new();

    public static Dictionary<string, string> CaptureUsers(IUserManager userManager)
    {
        var map = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
        foreach (var user in userManager.Users)
        {
            if (user is null)
            {
                continue;
            }

            var id = user.Id.ToString();
            var name = (user.Username ?? string.Empty).Trim().ToLowerInvariant();
            if (id != string.Empty && name != string.Empty)
            {
                map[id] = name;
            }
        }

        return map;
    }

    public static async Task PostSignedToSite(PluginConfiguration cfg, string endpoint, object payload)
    {
        var body = JsonSerializer.Serialize(payload);
        var ts = DateTimeOffset.UtcNow.ToUnixTimeSeconds().ToString();
        var nonce = Convert.ToHexString(RandomNumberGenerator.GetBytes(16)).ToLowerInvariant();
        var canonical = "POST\n" + endpoint + "\n" + ts + "\n" + nonce + "\n" + body;
        var secret = string.IsNullOrWhiteSpace(cfg.BridgeSharedSecret) ? cfg.BridgeApiKey : cfg.BridgeSharedSecret;
        var sig = Convert.ToHexString(HMACSHA256.HashData(Encoding.UTF8.GetBytes(secret), Encoding.UTF8.GetBytes(canonical))).ToLowerInvariant();

        using var req = new HttpRequestMessage(HttpMethod.Post, cfg.SiteBaseUrl.TrimEnd('/') + endpoint);
        req.Content = new StringContent(body, Encoding.UTF8, "application/json");
        req.Headers.TryAddWithoutValidation("X-Bridge-Key", cfg.BridgeApiKey);
        req.Headers.TryAddWithoutValidation("X-Bridge-Ts", ts);
        req.Headers.TryAddWithoutValidation("X-Bridge-Nonce", nonce);
        req.Headers.TryAddWithoutValidation("X-Bridge-Signature", sig);

        using var cts = new CancellationTokenSource(TimeSpan.FromSeconds(Math.Max(1, cfg.SiteSyncTimeoutSeconds)));
        using var resp = await Http.SendAsync(req, cts.Token).ConfigureAwait(false);
        resp.EnsureSuccessStatusCode();
    }

    public static async Task<JsonObject> PostSignedToSiteJson(PluginConfiguration cfg, string endpoint, object payload)
    {
        var body = JsonSerializer.Serialize(payload);
        var ts = DateTimeOffset.UtcNow.ToUnixTimeSeconds().ToString();
        var nonce = Convert.ToHexString(RandomNumberGenerator.GetBytes(16)).ToLowerInvariant();
        var canonical = "POST\n" + endpoint + "\n" + ts + "\n" + nonce + "\n" + body;
        var secret = string.IsNullOrWhiteSpace(cfg.BridgeSharedSecret) ? cfg.BridgeApiKey : cfg.BridgeSharedSecret;
        var sig = Convert.ToHexString(HMACSHA256.HashData(Encoding.UTF8.GetBytes(secret), Encoding.UTF8.GetBytes(canonical))).ToLowerInvariant();

        using var req = new HttpRequestMessage(HttpMethod.Post, cfg.SiteBaseUrl.TrimEnd('/') + endpoint);
        req.Content = new StringContent(body, Encoding.UTF8, "application/json");
        req.Headers.TryAddWithoutValidation("X-Bridge-Key", cfg.BridgeApiKey);
        req.Headers.TryAddWithoutValidation("X-Bridge-Ts", ts);
        req.Headers.TryAddWithoutValidation("X-Bridge-Nonce", nonce);
        req.Headers.TryAddWithoutValidation("X-Bridge-Signature", sig);

        using var cts = new CancellationTokenSource(TimeSpan.FromSeconds(Math.Max(1, cfg.SiteSyncTimeoutSeconds)));
        using var resp = await Http.SendAsync(req, cts.Token).ConfigureAwait(false);
        resp.EnsureSuccessStatusCode();
        var raw = await resp.Content.ReadAsStringAsync(cts.Token).ConfigureAwait(false);

        if (string.IsNullOrWhiteSpace(raw))
        {
            return new JsonObject
            {
                ["ok"] = resp.IsSuccessStatusCode,
                ["message"] = resp.IsSuccessStatusCode ? "empty_response" : "site_error",
            };
        }

        try
        {
            var node = JsonNode.Parse(raw) as JsonObject;
            return node ?? new JsonObject
            {
                ["ok"] = resp.IsSuccessStatusCode,
                ["message"] = raw,
            };
        }
        catch
        {
            return new JsonObject
            {
                ["ok"] = resp.IsSuccessStatusCode,
                ["message"] = raw,
            };
        }
    }

    public static Task<JsonObject> CreateInvitationCodeForJellyfinUser(PluginConfiguration cfg, string jellyfinUserId)
    {
        return PostSignedToSiteJson(cfg, "/api/plugin-sync/invitation-create", new
        {
            jellyfinUserId,
            source = "plugin",
        });
    }

    public static async Task<(bool ok, string? jellyfinUserId, string? error)> ProvisionJellyfinUser(
        IUserManager userManager,
        string username,
        string password)
    {
        var safeUsername = (username ?? string.Empty).Trim();
        if (safeUsername == string.Empty)
        {
            return (false, null, "username_required");
        }

        foreach (var existing in userManager.Users)
        {
            if (existing is null)
            {
                continue;
            }

            var existingName = (existing.Username ?? string.Empty).Trim();
            if (!string.Equals(existingName, safeUsername, StringComparison.OrdinalIgnoreCase))
            {
                continue;
            }

            var existingId = existing.Id.ToString();
            await TrySetPassword(userManager, existing, password).ConfigureAwait(false);
            return (true, existingId, null);
        }

        try
        {
            var createTask = userManager.CreateUserAsync(safeUsername);
            var created = await createTask.ConfigureAwait(false);
            await TrySetPassword(userManager, created, password).ConfigureAwait(false);
            return (true, created.Id.ToString(), null);
        }
        catch (Exception ex)
        {
            return (false, null, ex.Message);
        }
    }

    private static async Task TrySetPassword(IUserManager userManager, object user, string password)
    {
        var pass = (password ?? string.Empty).Trim();
        if (pass == string.Empty)
        {
            return;
        }

        var methods = userManager.GetType().GetMethods()
            .Where(m => m.Name == "ChangePassword")
            .ToList();

        foreach (var method in methods)
        {
            var parameters = method.GetParameters();
            if (parameters.Length != 2)
            {
                continue;
            }

            var userType = parameters[0].ParameterType;
            if (!userType.IsInstanceOfType(user))
            {
                continue;
            }

            var secondType = parameters[1].ParameterType;
            if (secondType != typeof(string))
            {
                continue;
            }

            var result = method.Invoke(userManager, new[] { user, pass });
            if (result is Task task)
            {
                await task.ConfigureAwait(false);
            }
            return;
        }
    }
}
