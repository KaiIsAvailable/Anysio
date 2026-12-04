"use strict";

async function sendMessage(message) {
  try {
    await browser.runtime.sendMessage(message);
  } catch (error) {
    if (error?.message?.includes('Receiving end does not exist')) {
      debug.log(`No receiver for message with type ${message.type}`);
      return;
    }
    debug.error(`Error sending message with type ${message.type}`, error);
  }
}