import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { useColorScheme } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { dark, light } from '../theme/tokens';

const THEME_STORAGE_KEY = '@coffee/theme_mode';
const VALID_MODES = ['light', 'dark', 'system'];

const ThemeContext = createContext({
  ...light,
  colors: light,
  isDark: false,
  scheme: 'light',
  themeMode: 'light',
  isThemeReady: false,
  setThemeMode: async () => {},
});

export function ThemeProvider({ children }) {
  const systemScheme = useColorScheme();
  const [themeMode, setThemeModeState] = useState('light');
  const [isThemeReady, setIsThemeReady] = useState(false);

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const stored = await AsyncStorage.getItem(THEME_STORAGE_KEY);
        if (active && stored && VALID_MODES.includes(stored)) {
          setThemeModeState(stored);
        }
      } catch (_) {
        // Mặc định chế độ Sáng màu Kem Cà phê
      } finally {
        if (active) {
          setIsThemeReady(true);
        }
      }
    })();

    return () => {
      active = false;
    };
  }, []);

  const setThemeMode = useCallback(async (nextMode) => {
    if (!VALID_MODES.includes(nextMode)) {
      return;
    }
    setThemeModeState(nextMode);
    try {
      await AsyncStorage.setItem(THEME_STORAGE_KEY, nextMode);
    } catch (_) {}
  }, []);

  const isDark = themeMode === 'system' ? systemScheme === 'dark' : themeMode === 'dark';

  const value = useMemo(() => {
    const palette = isDark ? dark : light;
    return {
      ...palette,
      colors: palette,
      isDark,
      scheme: isDark ? 'dark' : 'light',
      themeMode,
      isThemeReady,
      setThemeMode,
    };
  }, [isDark, themeMode, isThemeReady, setThemeMode]);

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme() {
  return useContext(ThemeContext);
}

