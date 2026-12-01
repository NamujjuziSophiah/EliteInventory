const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel applications. By default, we are compiling the CSS
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/js/app.js', 'public/js')
    .postCss('resources/css/app.css', 'public/css', [
        //
    ]);

mix.override(config => {
    const devServer = config.devServer;

    if (!devServer || !devServer.onBeforeSetupMiddleware) {
        return config;
    }

    delete devServer.onBeforeSetupMiddleware;

    devServer.server = devServer.https ? 'https' : 'http';
    delete devServer.https;

    const setupMiddlewares = devServer.setupMiddlewares;
    devServer.setupMiddlewares = (middlewares, server) => {
        middlewares.unshift({
            name: 'mix-hmr-url-normalization',
            middleware(request, _, next) {
                request.url = request.url.replace(/^\/\//, '/');
                next();
            }
        });

        return setupMiddlewares
            ? setupMiddlewares(middlewares, server)
            : middlewares;
    };

    return config;
});
