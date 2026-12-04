"use strict";
const MAX_URL_LENGTH = 2000;
const OPENED_TABS_MIN_DELAY_MS = 50;
const OPENED_TABS_MAX_DELAY_MS = 500;
const SCORE_TO_STATE = {
  100: 'trusted',
  50: 'unknown',
  0: 'untrusted'
};
class SafeBrowsingComponent {
  isSweeping = false;
  sweepRequested = false;
  async check(url, previousUrl, trt, trq, clickId, refClickId, isRecheck = false) {
    const eventTimestamp = Date.now();
    const [nid, os, cc] = await Promise.all([loadAnonyId(), getOperatingSystem(), userData.getGeo()]);
    const {
      data,
      error
    } = await serverApi.callUrl({
      url: API_URLS.safeBrowsingUrl,
      method: 'POST',
      data: {
        eventTimestamp,
        eventProperty1: nid,
        eventProperty2: clickId ?? '',
        eventProperty3: trt ?? '',
        eventProperty4: trq?.join(',') ?? '',
        eventProperty5: refClickId ?? '',
        eventProperty6: os,
        eventProperty7: cc,
        url: url.slice(0, MAX_URL_LENGTH),
        prevUrl: previousUrl ?? '',
        appVersion: getAppVersion(),
        appId: getExtensionId(),
        ...(isRecheck ? {
          isRecheck: true
        } : {})
      }
    });
    if (error || !data) {
      return {
        cause: null,
        score: null,
        state: 'no_data',
        eventTimestamp
      };
    }
    return {
      cause: data.cause ?? null,
      score: data.score ?? null,
      state: SCORE_TO_STATE[data.score] ?? 'unknown',
      eventTimestamp
    };
  }
  async storeVerdict(tabId, data) {
    await pageDataComponent.updateData(tabId, {
      safeBrowsing: {
        state: data.state,
        score: data.score,
        cause: data.cause,
        checkedAt: data.eventTimestamp
      }
    });
    if (tabId === (await getActiveTabId())) {
      await actionInCaseGetAppData();
    }
  }
  async checkTab(tabId, pageData) {
    try {
      const queued = await pageDataComponent.getData(tabId);
      if (queued?.safeBrowsing?.state !== 'pending') {
        return;
      }
      const safeBrowsingData = await this.check(pageData.pageUrl, pageData.previousUrl, undefined, undefined, pageData.clickId ?? undefined, undefined, true);
      const currentPageData = await pageDataComponent.getData(tabId);
      if (currentPageData?.pageUrl !== pageData.pageUrl) {
        return;
      }
      await this.storeVerdict(tabId, safeBrowsingData);
    } catch (e) {
      debug.error(`checkTab ${tabId} failed: ${e.message}`);
    }
  }
  sweepDelay() {
    const ms = OPENED_TABS_MIN_DELAY_MS + Math.floor(Math.random() * (OPENED_TABS_MAX_DELAY_MS - OPENED_TABS_MIN_DELAY_MS + 1));
    return new Promise(resolve => setTimeout(resolve, ms));
  }
  async checkOpenedTabs() {
    if (this.isSweeping) {
      this.sweepRequested = true;
      return;
    }
    this.isSweeping = true;
    try {
      do {
        this.sweepRequested = false;
        await this.sweep();
      } while (this.sweepRequested);
    } finally {
      this.isSweeping = false;
    }
  }
  async sweep() {
    const data = await pageDataComponent.getAllData();
    const entries = Object.entries(data).filter(([, pageData]) => pageData.isValidSite && pageData.safeBrowsing?.state === 'pending');
    debug.log(`[safe-browsing] sweeping ${entries.length} of ${Object.keys(data).length} tabs`);
    for (let i = 0; i < entries.length; i++) {
      const [tabId, pageData] = entries[i];
      await this.checkTab(Number(tabId), pageData);
      if (i < entries.length - 1) {
        await this.sweepDelay();
      }
    }
  }
}
const safeBrowsingComponent = new SafeBrowsingComponent();