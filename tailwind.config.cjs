module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui'],
            },
            colors: {
                brand: {
                    50: '#eef5ff',
                    100: '#dce9f8',
                    500: '#49678d',
                    700: '#263d54',
                    900: '#1a2b3c',
                },
                accent: '#f59e0b',
            },
        },
    },
    plugins: [],
};
