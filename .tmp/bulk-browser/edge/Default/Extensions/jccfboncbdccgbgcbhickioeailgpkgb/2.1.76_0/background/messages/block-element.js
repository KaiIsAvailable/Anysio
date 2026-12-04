"use strict";

async function actionInCaseBlockElement() {
  const tabId = await getActiveTabId();
  const delivered = await sendMessageToTab(tabId, {
    type: MESSAGE_TYPES.blockElementInContent,
    payload: null
  });
  if (!delivered) {
    debug.log('No receiver for the element picker', {
      tabId
    });
  }
}