const path = require('path');

module.exports = {
  entry: './src-react/index.tsx',
  output: {
    path: path.resolve(__dirname, 'assets/js'),
    filename: 'dashboard.bundle.js',
  },
  resolve: {
    extensions: ['.tsx', '.ts', '.js'],
  },
  module: {
    rules: [
      {
        test: /\.tsx?$/,
        use: 'ts-loader',
        exclude: /node_modules/,
      },
    ],
  },
};
