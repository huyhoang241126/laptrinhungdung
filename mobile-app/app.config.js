const appJson = require('./app.json');

module.exports = () => {
  const variant = process.env.APP_VARIANT || 'development';
  const isProduction = variant === 'production';

  const plugins = (appJson.expo.plugins || []).map((plugin) => {
    if (Array.isArray(plugin) && plugin[0] === 'expo-build-properties') {
      const prevConfig = plugin[1] || {};
      return [
        'expo-build-properties',
        {
          ...prevConfig,
          android: {
            ...(prevConfig.android || {}),
            // Chỉ tắt HTTP không mã hóa ở bản production; preview (.apk demo qua IP LAN) giữ true
            usesCleartextTraffic: !isProduction,
          },
        },
      ];
    }
    return plugin;
  });

  return {
    ...appJson.expo,
    plugins,
    extra: {
      ...(appJson.expo.extra || {}),
      appVariant: variant,
    },
  };
};
