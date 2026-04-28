using MediaBrowser.Model.Plugins;

namespace MonJellyfinBridge;

public class PluginConfiguration : BasePluginConfiguration
{
    public string BridgeApiKey { get; set; } = "CHANGE_ME_DOCKER_KEY";
    public string BridgeSharedSecret { get; set; } = "CHANGE_ME_DOCKER_SECRET";
    public string SiteBaseUrl { get; set; } = "http://site-web";
    public bool EnableSiteSync { get; set; } = true;
    public int MaxMembers { get; set; } = 10;
    public int SiteSyncTimeoutSeconds { get; set; } = 3;
}
