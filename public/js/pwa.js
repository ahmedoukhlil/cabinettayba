(() => {
  const config = window.PWA_CONFIG || {};
  const labels = config.locale === 'ar'
    ? { install: 'تثبيت التطبيق', enable: 'تفعيل الإشعارات', disable: 'إيقاف الإشعارات', enabled: 'تم تفعيل الإشعارات', denied: 'يجب السماح بالإشعارات من إعدادات المتصفح.', error: 'تعذر تفعيل الإشعارات.', promptTitle: 'فعّل إشعارات العيادة', promptBody: 'اسمح بالإشعارات لتلقي تحديثات المواعيد وإعلانات العيادة.', later: 'لاحقاً', close: 'إغلاق', video: 'مشاهدة الفيديو' }
    : { install: 'Installer l’application', enable: 'Activer les notifications', disable: 'Désactiver les notifications', enabled: 'Notifications activées', denied: 'Autorisez les notifications dans les réglages du navigateur.', error: 'Impossible d’activer les notifications.', promptTitle: 'Autoriser les notifications', promptBody: 'Recevez les mises à jour de rendez-vous et les annonces du cabinet.', later: 'Plus tard', close: 'Fermer', video: 'Voir la vidéo' };
  let installPrompt = null;
  let registration = null;
  let reloadingForServiceWorkerUpdate = false;
  const subscriptionStorageKey = config.subscriptionId ? `cabinet-push:${config.subscriptionId}` : null;
  const subscriptionSyncStorageKey = subscriptionStorageKey ? `${subscriptionStorageKey}:synced-at` : null;
  const SUBSCRIPTION_SYNC_INTERVAL = 6 * 60 * 60 * 1000;
  const announcementDismissKey = id => `cabinet-announcement:dismissed:${id}`;
  const clearAppBadge = () => {
    if (typeof navigator.clearAppBadge !== 'function') return;
    Promise.resolve(navigator.clearAppBadge()).catch(() => {});
  };
  const supportedVideoUrl = value => {
    try {
      const host = new URL(value).hostname.toLowerCase();
      return ['youtube.com', 'youtu.be', 'facebook.com', 'fb.watch', 'tiktok.com']
        .some(allowed => host === allowed || host.endsWith(`.${allowed}`));
    } catch (_) {
      return false;
    }
  };
  const supportedVideoEmbedUrl = value => {
    try {
      const url = new URL(value);
      const host = url.hostname.toLowerCase();
      return (host === 'www.youtube-nocookie.com' && url.pathname.startsWith('/embed/'))
        || (host === 'www.facebook.com' && url.pathname === '/plugins/video.php')
        || (host === 'www.tiktok.com' && url.pathname.startsWith('/player/v1/'));
    } catch (_) {
      return false;
    }
  };

  const installButtons = [...document.querySelectorAll('[data-pwa-install]')];
  const notificationButtons = [...document.querySelectorAll('[data-pwa-notifications]')];
  const actionGroups = [...document.querySelectorAll('[data-pwa-actions]')];

  const syncActionGroups = () => actionGroups.forEach(group => {
    const actionButtons = [...group.querySelectorAll('[data-pwa-install], [data-pwa-notifications]')];
    const hasVisibleAction = actionButtons.some(button => !button.hidden);
    const shouldHide = !hasVisibleAction || Boolean(document.querySelector('.modal-overlay'));
    if (group.hidden !== shouldHide) group.hidden = shouldHide;
    if (shouldHide) {
      const menu = group.querySelector('[data-pwa-actions-menu]');
      const toggle = group.querySelector('[data-pwa-actions-toggle]');
      if (menu && !menu.hidden) menu.hidden = true;
      toggle?.setAttribute('aria-expanded', 'false');
    }
  });

  actionGroups.forEach(group => {
    const toggle = group.querySelector('[data-pwa-actions-toggle]');
    const menu = group.querySelector('[data-pwa-actions-menu]');
    toggle?.addEventListener('click', () => {
      if (!menu) return;
      menu.hidden = !menu.hidden;
      toggle.setAttribute('aria-expanded', String(!menu.hidden));
    });
  });

  document.addEventListener('click', event => {
    actionGroups.forEach(group => {
      if (group.contains(event.target)) return;
      const menu = group.querySelector('[data-pwa-actions-menu]');
      const toggle = group.querySelector('[data-pwa-actions-toggle]');
      if (menu && !menu.hidden) menu.hidden = true;
      toggle?.setAttribute('aria-expanded', 'false');
    });
  });

  new MutationObserver(syncActionGroups).observe(document.body, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['hidden']
  });
  const notify = (message, type = 'info') => {
    if (window.showToast) window.showToast(message, type);
  };
  const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  const base64ToUint8Array = value => {
    const padding = '='.repeat((4 - value.length % 4) % 4);
    const raw = atob((value + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map(char => char.charCodeAt(0)));
  };

  const subscriptionUsesCurrentKey = subscription => {
    const configuredKey = base64ToUint8Array(config.vapidPublicKey || '');
    const storedKey = subscription?.options?.applicationServerKey;
    if (!storedKey || configuredKey.length === 0) return true;
    const storedBytes = new Uint8Array(storedKey);
    return storedBytes.length === configuredKey.length
      && storedBytes.every((value, index) => value === configuredKey[index]);
  };

  const subscriptionPayload = (subscription, replacesEndpoint = null) => {
    const json = subscription.toJSON();
    return {
      endpoint: json.endpoint,
      keys: json.keys,
      contentEncoding: PushManager.supportedContentEncodings?.[0] || 'aes128gcm',
      replacesEndpoint
    };
  };

  const clearStoredSubscriptionState = () => {
    if (subscriptionStorageKey) localStorage.removeItem(subscriptionStorageKey);
    if (subscriptionSyncStorageKey) localStorage.removeItem(subscriptionSyncStorageKey);
  };

  const request = (method, body) => fetch(config.subscribeUrl, {
    method,
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    },
    body: JSON.stringify(body)
  });

  const updateNotificationButtons = enabled => {
    notificationButtons.forEach(button => {
      button.hidden = false;
      button.dataset.enabled = enabled ? 'true' : 'false';
      button.textContent = enabled ? labels.disable : labels.enable;
    });
    syncActionGroups();
  };

  const hideNotificationOnboarding = () => document.getElementById('pwa-notification-onboarding')?.remove();

  const showNotificationOnboarding = () => {
    if (!config.subscribeUrl || !config.vapidPublicKey || Notification.permission === 'denied') return;
    if (subscriptionStorageKey && localStorage.getItem(subscriptionStorageKey) === '1') return;
    if (document.getElementById('pwa-notification-onboarding')) return;

    const panel = document.createElement('div');
    panel.id = 'pwa-notification-onboarding';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'true');
    panel.style.cssText = 'position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.62)';
    panel.innerHTML = `
      <div style="width:min(100%,26rem);border-radius:1rem;background:#fff;padding:1.5rem;box-shadow:0 24px 60px rgba(15,23,42,.3);text-align:${config.locale === 'ar' ? 'right' : 'left'}" dir="${config.locale === 'ar' ? 'rtl' : 'ltr'}">
        <div style="font-size:2rem;line-height:1" aria-hidden="true">🔔</div>
        <h2 style="margin:.8rem 0 .4rem;color:#0f172a;font-size:1.25rem;font-weight:800">${labels.promptTitle}</h2>
        <p style="margin:0;color:#475569;line-height:1.55">${labels.promptBody}</p>
        <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1.25rem;flex-wrap:wrap">
          <button type="button" data-notification-later style="border:1px solid #cbd5e1;border-radius:.7rem;background:#fff;color:#334155;padding:.7rem 1rem;font-weight:700;cursor:pointer">${labels.later}</button>
          <button type="button" data-notification-allow style="border:0;border-radius:.7rem;background:#1e3a8a;color:#fff;padding:.7rem 1rem;font-weight:700;cursor:pointer">${labels.enable}</button>
        </div>
      </div>`;
    document.body.appendChild(panel);
    panel.querySelector('[data-notification-later]').addEventListener('click', hideNotificationOnboarding);
    panel.querySelector('[data-notification-allow]').addEventListener('click', event => {
      hideNotificationOnboarding();
      notificationButtons[0]?.click();
      event.currentTarget.disabled = true;
    });
  };

  const clearAnnouncementQuery = () => {
    const url = new URL(window.location.href);
    if (!url.searchParams.has('announcement')) return;
    url.searchParams.delete('announcement');
    window.history.replaceState({}, '', `${url.pathname}${url.search}${url.hash}`);
  };

  const showAnnouncement = announcement => {
    if (!announcement?.id || !announcement.title || !announcement.body) return;
    if (localStorage.getItem(announcementDismissKey(announcement.id)) === '1') {
      clearAppBadge();
      clearAnnouncementQuery();
      return;
    }

    // Dès que le contenu est présenté, il n’est plus considéré comme non vu.
    clearAppBadge();

    document.getElementById('patient-announcement-modal')?.remove();

    const overlay = document.createElement('div');
    overlay.id = 'patient-announcement-modal';
    overlay.className = 'modal-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'patient-announcement-title');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:10020;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.68)';

    const panel = document.createElement('section');
    panel.dir = config.locale === 'ar' ? 'rtl' : 'ltr';
    panel.style.cssText = `width:min(100%,34rem);max-height:calc(100dvh - 2rem);overflow:auto;border-radius:1rem;background:#fff;box-shadow:0 24px 70px rgba(15,23,42,.38);text-align:${config.locale === 'ar' ? 'right' : 'left'}`;

    const header = document.createElement('header');
    header.style.cssText = 'display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:1.25rem 1.25rem 1rem;border-bottom:1px solid #e2e8f0';

    const heading = document.createElement('h2');
    heading.id = 'patient-announcement-title';
    heading.dir = 'auto';
    heading.textContent = announcement.title;
    heading.style.cssText = 'margin:0;color:#0f172a;font-size:1.2rem;line-height:1.4;font-weight:800';

    const closeTop = document.createElement('button');
    closeTop.type = 'button';
    closeTop.setAttribute('aria-label', labels.close);
    closeTop.textContent = '×';
    closeTop.style.cssText = 'flex:0 0 auto;border:0;background:transparent;color:#64748b;font-size:1.75rem;line-height:1;cursor:pointer';
    header.append(heading, closeTop);

    const content = document.createElement('p');
    content.dir = 'auto';
    content.textContent = announcement.body;
    content.style.cssText = 'margin:0;padding:1.25rem;color:#334155;font-size:1rem;line-height:1.75;white-space:pre-wrap';

    const media = document.createElement('div');
    media.style.cssText = 'display:grid;gap:.8rem;padding:0 1.25rem 1.25rem';
    if (announcement.imageUrl) {
      const image = document.createElement('img');
      image.src = announcement.imageUrl;
      image.alt = '';
      image.loading = 'eager';
      image.style.cssText = 'display:block;width:100%;max-height:22rem;object-fit:contain;border-radius:.8rem;background:#f8fafc';
      image.addEventListener('error', () => image.remove());
      media.appendChild(image);
    }
    if (announcement.videoUrl && supportedVideoUrl(announcement.videoUrl)) {
      if (announcement.videoEmbedUrl && supportedVideoEmbedUrl(announcement.videoEmbedUrl)) {
        const videoFrame = document.createElement('iframe');
        videoFrame.src = announcement.videoEmbedUrl;
        videoFrame.title = announcement.title;
        videoFrame.loading = 'lazy';
        videoFrame.referrerPolicy = 'strict-origin-when-cross-origin';
        videoFrame.allow = 'accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen';
        videoFrame.setAttribute('allowfullscreen', '');
        videoFrame.style.cssText = 'display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:.8rem;background:#0f172a';
        media.appendChild(videoFrame);
      }
      const videoLink = document.createElement('a');
      videoLink.href = announcement.videoUrl;
      videoLink.target = '_blank';
      videoLink.rel = 'noopener noreferrer';
      videoLink.textContent = labels.video;
      videoLink.style.cssText = 'display:flex;min-height:3rem;align-items:center;justify-content:center;border:1px solid #1e3a8a;border-radius:.75rem;color:#1e3a8a;font-weight:700;text-decoration:none';
      media.appendChild(videoLink);
    }

    const footer = document.createElement('footer');
    footer.style.cssText = 'padding:0 1.25rem 1.25rem';
    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.textContent = labels.close;
    closeButton.style.cssText = 'width:100%;min-height:3rem;border:0;border-radius:.75rem;background:#1e3a8a;color:#fff;font-size:1rem;font-weight:700;cursor:pointer';
    footer.appendChild(closeButton);
    panel.append(header, content);
    if (media.childElementCount) panel.appendChild(media);
    panel.appendChild(footer);
    overlay.appendChild(panel);

    const dismiss = () => {
      localStorage.setItem(announcementDismissKey(announcement.id), '1');
      overlay.remove();
      clearAnnouncementQuery();
      syncActionGroups();
    };
    closeTop.addEventListener('click', dismiss);
    closeButton.addEventListener('click', dismiss);
    overlay.addEventListener('click', event => {
      if (event.target === overlay) dismiss();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && overlay.isConnected) dismiss();
    }, { once: true });

    document.body.appendChild(overlay);
    syncActionGroups();
    closeTop.focus();
  };

  const loadAnnouncement = async () => {
    if (!config.announcementUrl) return;
    const token = new URL(window.location.href).searchParams.get('announcement');
    if (!standalone && !token) return;
    try {
      const url = new URL(config.announcementUrl, window.location.origin);
      if (token) url.searchParams.set('announcement', token);
      const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
        cache: 'no-store'
      });
      if (response.status === 204) {
        clearAppBadge();
        clearAnnouncementQuery();
        return;
      }
      if (!response.ok) throw new Error('announcement fetch failed');
      showAnnouncement(await response.json());
    } catch (error) {
      console.error('Patient announcement failed', error);
    }
  };

  const initialise = async () => {
    if (!('serviceWorker' in navigator)) return;
    try {
      navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (reloadingForServiceWorkerUpdate) return;
        reloadingForServiceWorkerUpdate = true;
        window.location.reload();
      });

      registration = await navigator.serviceWorker.register('/service-worker.js', {
        scope: '/',
        updateViaCache: 'none'
      });
      await registration.update();
      await navigator.serviceWorker.ready;
      if (config.subscribeUrl && config.vapidPublicKey && 'PushManager' in window) {
        let existing = await registration.pushManager.getSubscription();
        let enabled = Boolean(existing && subscriptionStorageKey && localStorage.getItem(subscriptionStorageKey) === '1');

        if (enabled && !subscriptionUsesCurrentKey(existing)) {
          const replacesEndpoint = existing.endpoint;
          await existing.unsubscribe();
          existing = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: base64ToUint8Array(config.vapidPublicKey)
          });
          const response = await request('POST', subscriptionPayload(existing, replacesEndpoint));
          enabled = response.ok;
          if (enabled) {
            localStorage.setItem(subscriptionSyncStorageKey, String(Date.now()));
          } else {
            clearStoredSubscriptionState();
          }
        }

        // Une base tenant peut être restaurée ou déplacée alors que le navigateur
        // conserve encore son abonnement. Réinscrire périodiquement l'abonnement
        // évite un faux état « activé » côté PWA sans ligne correspondante en base.
        if (enabled && subscriptionSyncStorageKey) {
          const lastSync = Number(localStorage.getItem(subscriptionSyncStorageKey) || 0);
          if (!lastSync || Date.now() - lastSync >= SUBSCRIPTION_SYNC_INTERVAL) {
            const response = await request('POST', subscriptionPayload(existing));
            enabled = response.ok;
            if (enabled) {
              localStorage.setItem(subscriptionSyncStorageKey, String(Date.now()));
            } else {
              clearStoredSubscriptionState();
            }
          }
        }

        updateNotificationButtons(enabled);
        if (standalone && !enabled) window.setTimeout(showNotificationOnboarding, 500);
      }
    } catch (error) {
      console.error('PWA registration failed', error);
    }
  };

  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    installPrompt = event;
    if (!standalone) installButtons.forEach(button => { button.hidden = false; button.textContent = labels.install; });
    syncActionGroups();
  });

  window.addEventListener('appinstalled', () => {
    installButtons.forEach(button => { button.hidden = true; });
    syncActionGroups();
    window.setTimeout(showNotificationOnboarding, 300);
  });

  if (!standalone && /iphone|ipad|ipod/i.test(navigator.userAgent)) {
    installButtons.forEach(button => { button.hidden = false; button.textContent = labels.install; });
    syncActionGroups();
  }

  installButtons.forEach(button => button.addEventListener('click', async () => {
    if (installPrompt) {
      await installPrompt.prompt();
      installPrompt = null;
    } else if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
      notify(config.locale === 'ar' ? 'اضغط مشاركة ثم «إضافة إلى الشاشة الرئيسية».' : 'Touchez Partager puis « Sur l’écran d’accueil ».');
    }
  }));

  notificationButtons.forEach(button => button.addEventListener('click', async () => {
    if (!registration) return notify(labels.error, 'error');
    button.disabled = true;
    try {
      let existing = await registration.pushManager.getSubscription();
      let replacesEndpoint = null;
      if (existing && !subscriptionUsesCurrentKey(existing)) {
        replacesEndpoint = existing.endpoint;
        await existing.unsubscribe();
        existing = null;
        clearStoredSubscriptionState();
      }
      const enabledForThisContext = existing && subscriptionStorageKey && localStorage.getItem(subscriptionStorageKey) === '1';
      if (enabledForThisContext) {
        const response = await request('DELETE', { endpoint: existing.endpoint });
        if (!response.ok) throw new Error('unsubscribe failed');
        clearStoredSubscriptionState();
        updateNotificationButtons(false);
        return;
      }

      const permission = Notification.permission === 'granted'
        ? 'granted'
        : await Notification.requestPermission();
      if (permission !== 'granted') return notify(labels.denied, 'warning');
      let subscription = existing;
      let createdSubscription = false;
      if (!subscription) {
        subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: base64ToUint8Array(config.vapidPublicKey)
          });
        createdSubscription = true;
      }
      const response = await request('POST', subscriptionPayload(subscription, replacesEndpoint));
      if (!response.ok) {
        if (createdSubscription) await subscription.unsubscribe();
        throw new Error('subscribe failed');
      }
      if (subscriptionStorageKey) localStorage.setItem(subscriptionStorageKey, '1');
      if (subscriptionSyncStorageKey) localStorage.setItem(subscriptionSyncStorageKey, String(Date.now()));
      updateNotificationButtons(true);
      notify(labels.enabled, 'success');
    } catch (error) {
      console.error(error);
      notify(labels.error, 'error');
    } finally {
      button.disabled = false;
    }
  }));

  syncActionGroups();
  initialise();
  loadAnnouncement();
})();
