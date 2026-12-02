import { defineConfig, devices } from '@playwright/test';
import path from 'node:path';

const STORAGE_STATE_PATH = path.join( __dirname, '../../artifacts/storage-states/admin.json' );

process.env.STORAGE_STATE_PATH ??= STORAGE_STATE_PATH;
process.env.WP_BASE_URL ??= 'http://localhost:8888';

export default defineConfig( {
	testDir: '.',
	outputDir: '../../artifacts/test-results',
	globalSetup: require.resolve( './global-setup.ts' ),
	fullyParallel: false,
	workers: 1,
	retries: 0,
	timeout: 120_000,
	reporter: 'list',
	use: {
		baseURL: process.env.WP_BASE_URL,
		storageState: process.env.STORAGE_STATE_PATH,
		viewport: { width: 1440, height: 900 },
		screenshot: 'only-on-failure',
		trace: 'retain-on-failure',
		...devices[ 'Desktop Chrome' ],
	},
} );
