"use strict";

async function applyNewSettingsOnTabs(tabIds, afterRefresh) {
  try {
    await pageDataComponent.refreshBulk(tabIds);
    await updateIcon();
    afterRefresh?.();
    let framesWithoutReceiver = 0;
    for (const tabId of tabIds) {
      const frames = (await getAllFrames(tabId)) || [];
      for (const {
        url,
        frameId
      } of frames) {
        const frameData = await pageDataComponent.getFramePageData({
          tabId,
          frameId,
          frameUrl: url
        });
        if (frameData.isValidSite) {
          const delivered = await sendMessageToTab(tabId, {
            type: MESSAGE_TYPES.updatePageData,
            payload: {
              pageData: frameData
            }
          }, {
            frameId
          });
          if (!delivered) {
            framesWithoutReceiver += 1;
          }
        }
      }
    }
    if (framesWithoutReceiver) {
      debug.log(`applyNewSettingsOnTabs: ${framesWithoutReceiver} frame(s) had no receiver`);
    }
  } catch (error) {
    debug.error(`Error in applyNewSettingsOnTabs: ${error}`);
  }
}