import { Linking } from 'react-native';
import * as WebBrowser from 'expo-web-browser';

export async function openVoltRedirectUrl(url: string): Promise<void> {
  try {
    await WebBrowser.openBrowserAsync(url, {
      presentationStyle: WebBrowser.WebBrowserPresentationStyle.FULL_SCREEN,
      toolbarColor: '#2c3179',
      controlsColor: '#ffffff',
    });
  } catch {
    await Linking.openURL(url);
  }
}
