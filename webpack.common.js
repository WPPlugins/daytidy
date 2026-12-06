const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');

module.exports = {
    entry: {
        backend: [
            './assets/src/js/backend.js',
            './assets/src/scss/backend.scss',
        ],
        'backend-bookings': [
            './assets/src/js/backend-bookings.js',
        ],
        'backend-ai-connections': './assets/src/js/backend-ai-connections.js',
        'widget-editor': './assets/src/js/widget-editor.js',
        widgets: './assets/src/scss/widgets.scss',
        'backend-block-editor-revision': './assets/src/js/backend-block-editor-revision.js',
        'backend-command-palette': './assets/src/js/backend-command-palette.js',
        'backend-offering-quick-edit': './assets/src/js/backend-offering-quick-edit.js',
        frontend: [
            './assets/src/js/frontend.js',
            './assets/src/scss/frontend.scss',
        ],
        'frontend-forms': [
            './assets/src/js/frontend-forms.js',
            './assets/src/scss/frontend-forms.scss',
        ],
        'frontend-booking': [
            './assets/src/js/frontend-booking.js',
            './assets/src/scss/frontend-booking.scss',
        ],
        'frontend-portal': [
            './assets/src/js/frontend-portal.js',
            './assets/src/scss/frontend-portal.scss',
        ],
        'frontend-payment': [
            './assets/src/js/frontend-payment.js',
        ],
        'frontend-views': [
            './assets/src/js/frontend-views.js',
            './assets/src/scss/frontend-views.scss',
        ],
        'frontend-calendar': [
            './assets/src/js/frontend-calendar.js',
        ],
        'frontend-dashboard-manage': [
            './assets/src/js/frontend-dashboard-manage.js',
            './assets/src/scss/frontend-dashboard-manage.scss',
        ],
        'frontend-dashboard-editor': [
            './assets/src/js/frontend-dashboard-editor.js',
            './assets/src/scss/frontend-dashboard-editor.scss',
        ],
        'frontend-single-offering': './assets/src/scss/frontend-single-offering.scss',
        'admin-bar': [
            './assets/src/js/admin-bar.js',
            './assets/src/scss/admin-bar.scss',
        ],
        editor: [
            './assets/src/js/editor.js',
        ],
        'icon-scope': './assets/src/scss/icon-scope.scss',
        'shared-ui': './assets/src/scss/shared-ui.scss',
        tokens: './assets/src/scss/tokens.scss',
        'dashboard-widget': './assets/src/scss/dashboard-widget.scss',
        'wp-backend': [
            './assets/src/js/wp-backend.js',
            './assets/src/scss/wp-backend.scss',
        ],
    },
    output: {
        filename: 'js/[name].min.js',
        path: path.resolve(__dirname, 'assets/dist'),
        clean: true,
    },
    plugins: [
        new MiniCssExtractPlugin({
            filename: 'css/[name].css',
        }),
    ],
    module: {
        rules: [{
            test: /\.scss$/,
            use: [{
                loader: MiniCssExtractPlugin.loader
            }, {
                loader: 'css-loader'
            }, {
                loader: 'postcss-loader'
            }, {
                loader: 'sass-loader',
                options: {
                    sassOptions: {
                        silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
                    },
                },
            }]
        }, {
            test: /\.woff2$/,
            type: 'asset/resource',
            generator: {
                filename: 'fonts/[name][ext]',
            },
        }]
    }
};
