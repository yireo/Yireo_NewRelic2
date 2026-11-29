import {test, expect, Page, Response} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const TEST_PRODUCT = {sku: 'newrelic2-test-product', name: 'NewRelic2 Test Product'};
export const TEST_PRODUCT_URL = '/newrelic2-test-product.html';

export type RecordedCall = {function: string, arguments: any[]};

export const defaultConfig = {
    'newrelic2/settings/enabled': 1,
    'newrelic2/settings/fake_module': 1,
    'newrelic2/settings/appname': 'newrelic2-playwright',
    'newrelic2/settings/track_controller': 1,
    'newrelic2/settings/real_user_monitoring': 0,
    'newrelic2/settings/send_customer_id': 0,
    'newrelic2/settings/track_blocks': 0,
    'newrelic2/settings/track_models': 0,
    'newrelic2/settings/debug': 0,
    'csp/mode/storefront/report_only': 1,
};

const token = () => process.env.TEST_TOKEN;

/**
 * Configure the module and the theme via the Loki_FunctionalTests endpoint
 *
 * The endpoint resets the theme to Magento/luma when `theme` is missing, so the theme is passed with every call.
 */
export async function configureNewRelic(page: Page, theme: string, config: Record<string, any> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({
                theme,
                product: TEST_PRODUCT,
                config: {...defaultConfig, ...config},
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

/**
 * Open a page, bypassing the full page cache, so the recorded calls belong to this very rendering
 */
export async function openPage(page: Page, path: string = '/'): Promise<Response> {
    const separator = path.includes('?') ? '&' : '?';
    const response = await page.goto(path + separator + 'newrelic2=' + Date.now());
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path}`).toBe(200);
    await page.waitForLoadState('load');
    return response!;
}

/**
 * Return the New Relic agent calls that the fixture module Yireo_NewRelic2TestFixture added to the page
 */
export async function getRecordedCalls(page: Page): Promise<RecordedCall[]> {
    const json = await page.locator('#newrelic2-test-calls').textContent();
    expect(json, 'Recorded calls (is Yireo_NewRelic2TestFixture enabled?)').not.toBeNull();
    return JSON.parse(json!);
}

export function getCallArguments(calls: RecordedCall[], name: string): any[][] {
    return calls.filter(call => call.function === name).map(call => call.arguments);
}

export function getCustomParameters(calls: RecordedCall[]): Record<string, any> {
    const parameters: Record<string, any> = {};
    for (const [name, value] of getCallArguments(calls, 'newrelic_add_custom_parameter')) {
        parameters[name] = value;
    }

    return parameters;
}

export async function getTimingMarker(page: Page, key: 'newrelic2Header' | 'newrelic2Footer') {
    return page.evaluate(datasetKey => document.documentElement.dataset[datasetKey], key);
}

export async function getTimingScriptLocation(page: Page, marker: string): Promise<string[]> {
    return page.evaluate(text => Array.from(document.querySelectorAll('script'))
        .filter(script => (script.textContent ?? '').includes(text))
        .map(script => script.closest('head') ? 'head' : 'body'), marker);
}

export {test, expect};
