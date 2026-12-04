"use strict";

async function actionInCaseGetPageDataForContent({
  payload: {
    url,
    isMainFrame
  }
}, {
  tab,
  frameId
} = {}) {
  if (typeof tab?.id === 'number' && tab.id !== browser.tabs.TAB_ID_NONE) {
    const pageData = await pageDataComponent.getFramePageData({
      tabId: tab.id,
      frameId,
      frameUrl: url,
      isMainFrame
    });
    const delivered = await sendMessageToTab(tab.id, {
      type: MESSAGE_TYPES.getPageDataForContentResponse,
      payload: {
        pageData
      }
    }, {
      frameId
    });
    if (!delivered) {
      debug.log('No receiver for page data', {
        tabId: tab.id,
        frameId
      });
    }
  }
}