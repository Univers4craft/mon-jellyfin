namespace MonJellyfinBridge;

public class BridgeRequest
{
    public string Action { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string DisplayName { get; set; } = string.Empty;
    public string Password { get; set; } = string.Empty;
    public string Membership { get; set; } = string.Empty;
    public string JellyfinUserId { get; set; } = string.Empty;
    public string? ExpiresAt { get; set; }
    public bool? IsActive { get; set; }
}

public class BridgeResponse
{
    public bool Ok { get; set; }
    public string Message { get; set; } = string.Empty;
    public string? JellyfinUserId { get; set; }
}

public class CatalogStatsResponse
{
    public bool Ok { get; set; }
    public string Message { get; set; } = string.Empty;
    public Dictionary<string, int> Stats { get; set; } = new();
    public List<Dictionary<string, object?>> Categories { get; set; } = new();
    public Dictionary<string, List<Dictionary<string, object?>>> Latest { get; set; } = new();
}
