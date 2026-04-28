(function () {
  var entryClass = 'bridgeReferralEntry';
  var pageId = 'myPreferencesMenuPage';
  var injectionTimer = null;
  var observer = null;

  function isPreferencesRoute() {
    return (window.location.hash || '').indexOf('mypreferencesmenu') !== -1;
  }

  function getReferralUrl() {
    var protocol = window.location.protocol || 'http:';
    var hostname = window.location.hostname || 'localhost';
    var token = getJellyfinToken();
    var url = protocol + '//' + hostname + ':8000/abonnement';

    if (token) {
      url += '?jf_token=' + encodeURIComponent(token);
    }

    return url;
  }

  function getCurrentServerId() {
    if (!window.ApiClient) {
      return '';
    }

    if (typeof window.ApiClient.serverId === 'function') {
      return window.ApiClient.serverId() || '';
    }

    if (window.ApiClient._serverInfo && window.ApiClient._serverInfo.Id) {
      return window.ApiClient._serverInfo.Id;
    }

    return '';
  }

  function getJellyfinToken() {
    if (window.ApiClient) {
      if (typeof window.ApiClient.accessToken === 'function') {
        var accessToken = window.ApiClient.accessToken();
        if (accessToken) {
          return accessToken;
        }
      }

      if (window.ApiClient._serverInfo && window.ApiClient._serverInfo.AccessToken) {
        return window.ApiClient._serverInfo.AccessToken;
      }
    }

    try {
      var credentialStore = window.localStorage.getItem('jellyfin_credentials');
      if (credentialStore) {
        var parsedCredentials = JSON.parse(credentialStore);
        if (parsedCredentials && parsedCredentials.AccessToken) {
          return parsedCredentials.AccessToken;
        }

        var currentServerId = getCurrentServerId();
        if (parsedCredentials && Array.isArray(parsedCredentials.Servers)) {
          var matchingServer = parsedCredentials.Servers.find(function (server) {
            if (!server || !server.AccessToken) {
              return false;
            }

            if (!currentServerId) {
              return true;
            }

            return server.Id === currentServerId;
          });

          if (matchingServer && matchingServer.AccessToken) {
            return matchingServer.AccessToken;
          }
        }
      }
    } catch (error) {
      console.warn('Unable to read Jellyfin credentials from storage.', error);
    }

    return '';
  }

  function updateEntryTarget(link) {
    var referralUrl = getReferralUrl();
    link.href = referralUrl;
    return referralUrl;
  }

  function createEntry() {
    var link = document.createElement('a');
    link.className = entryClass + ' listItem-border';
    link.href = '#';
    link.target = '_blank';
    link.rel = 'noreferrer noopener';
    link.style.display = 'block';
    link.style.padding = '0';
    link.style.margin = '0';
    link.addEventListener('mouseenter', function () {
      updateEntryTarget(link);
    });
    link.addEventListener('focus', function () {
      updateEntryTarget(link);
    });
    link.addEventListener('click', function (event) {
      var referralUrl = updateEntryTarget(link);
      event.preventDefault();
      event.stopPropagation();

      var openedWindow = window.open(referralUrl, '_blank', 'noopener,noreferrer');
      if (!openedWindow) {
        window.location.assign(referralUrl);
      }
    });
    link.innerHTML = [
      '<div class="listItem">',
      '  <span class="material-icons listItemIcon listItemIcon-transparent redeem" aria-hidden="true"></span>',
      '  <div class="listItemBody">',
      '    <div class="listItemBodyText">Parrainage</div>',
      '    <div class="listItemBodyText listItemBodyText-secondary">Gerer mes codes et invitations</div>',
      '  </div>',
      '</div>'
    ].join('');
    updateEntryTarget(link);
    return link;
  }

  function injectReferralEntry() {
    var page = document.getElementById(pageId);
    if (!page) {
      return false;
    }

    if (page.querySelector('.' + entryClass)) {
      return true;
    }

    var container = page.querySelector('.verticalSection.verticalSection-extrabottompadding') ||
      page.querySelector('.verticalSection') ||
      page.querySelector('.content-primary');
    if (!container) {
      return false;
    }

    var entry = createEntry();
    var controlsLink = container.querySelector('.lnkControlsPreferences');

    if (controlsLink && controlsLink.nextSibling) {
      container.insertBefore(entry, controlsLink.nextSibling);
      return true;
    }

    container.appendChild(entry);
    return true;
  }

  function scheduleInjectionAttempts() {
    var attempts = 0;

    if (injectionTimer) {
      window.clearInterval(injectionTimer);
      injectionTimer = null;
    }

    if (!isPreferencesRoute()) {
      return;
    }

    injectReferralEntry();

    injectionTimer = window.setInterval(function () {
      attempts += 1;

      if (injectReferralEntry() && attempts >= 3) {
        window.clearInterval(injectionTimer);
        injectionTimer = null;
        return;
      }

      if (attempts >= 30 || !isPreferencesRoute()) {
        window.clearInterval(injectionTimer);
        injectionTimer = null;
      }
    }, 250);
  }

  function watchPreferencesPage() {
    scheduleInjectionAttempts();

    if (observer) {
      observer.disconnect();
    }

    observer = new MutationObserver(function () {
      if (isPreferencesRoute()) {
        injectReferralEntry();
      }
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', watchPreferencesPage, { once: true });
  } else {
    watchPreferencesPage();
  }

  window.addEventListener('hashchange', scheduleInjectionAttempts);
  window.addEventListener('pageshow', scheduleInjectionAttempts);
  window.addEventListener('focus', function () {
    if (isPreferencesRoute()) {
      scheduleInjectionAttempts();
    }
  });
})();