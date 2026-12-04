"use strict";

async function actionInCaseUndoBlockedElements() {
  const activeTabId = await getActiveTabId();
  await unblockElementsOnPage(activeTabId);
  await sendMessage({
    type: MESSAGE_TYPES.undoBlockedElementsResponse,
    payload: {
      forStandsPopup: true
    }
  });
  const delivered = await sendMessageToTab(activeTabId, {
    type: MESSAGE_TYPES.undoBlockedElementsResponse,
    payload: null
  });
  if (!delivered) {
    debug.log('No receiver for the undo response', {
      activeTabId
    });
  }
}