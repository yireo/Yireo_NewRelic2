import {
    test,
    expect,
    configureNewRelic,
    openPage,
    getRecordedCalls,
    getCallArguments,
    getCustomParameters,
    getTimingMarker,
    getTimingScriptLocation,
    TEST_PRODUCT,
    TEST_PRODUCT_URL,
} from './newrelic2';

const headerMarker = 'dataset.newrelic2Header';
const footerMarker = 'dataset.newrelic2Footer';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineNewRelic2RumTests(theme: string) {
    test('does not add the RUM scripts by default', async function ({page}) {
        await configureNewRelic(page, theme);
        await openPage(page);

        expect(await getTimingScriptLocation(page, headerMarker)).toEqual([]);
        expect(await getTimingScriptLocation(page, footerMarker)).toEqual([]);
        expect(await getTimingMarker(page, 'newrelic2Header')).toBeUndefined();
        expect(await getTimingMarker(page, 'newrelic2Footer')).toBeUndefined();
    });

    test('adds the RUM header to the head and the footer to the body', async function ({page}) {
        await configureNewRelic(page, theme, {'newrelic2/settings/real_user_monitoring': 1});
        await openPage(page);

        expect(await getTimingScriptLocation(page, headerMarker)).toEqual(['head']);
        expect(await getTimingScriptLocation(page, footerMarker)).toEqual(['body']);
        await expect.poll(() => getTimingMarker(page, 'newrelic2Header')).toBe('executed');
        await expect.poll(() => getTimingMarker(page, 'newrelic2Footer')).toBe('executed');
    });

    test('runs the RUM scripts with an enforced CSP', async function ({page}) {
        await configureNewRelic(page, theme, {
            'newrelic2/settings/real_user_monitoring': 1,
            'csp/mode/storefront/report_only': 0,
            'csp/policies/storefront/scripts/inline': 0,
        });
        await openPage(page);

        await expect.poll(() => getTimingMarker(page, 'newrelic2Header'), 'Header script allowed by CSP').toBe('executed');
        await expect.poll(() => getTimingMarker(page, 'newrelic2Footer'), 'Footer script allowed by CSP').toBe('executed');
    });

    test('does not add the RUM scripts when the module is disabled', async function ({page}) {
        await configureNewRelic(page, theme, {
            'newrelic2/settings/enabled': 0,
            'newrelic2/settings/real_user_monitoring': 1,
        });
        await openPage(page);

        expect(await getTimingScriptLocation(page, headerMarker)).toEqual([]);
        expect(await getTimingScriptLocation(page, footerMarker)).toEqual([]);
    });
}

export function defineNewRelic2TrackingTests(theme: string) {
    test('names the transaction after the full action name', async function ({page}) {
        await configureNewRelic(page, theme);
        await openPage(page);

        const calls = await getRecordedCalls(page);
        expect(getCallArguments(calls, 'newrelic_set_appname')).toEqual([['newrelic2-playwright', true]]);
        expect(getCallArguments(calls, 'newrelic_name_transaction')).toEqual([['cms/index/index']]);

        const parameters = getCustomParameters(calls);
        expect(parameters['magento_controller']).toBe('Magento_Cms');
        expect(parameters['magento_request']).toBe('cms/index/index');
        expect(parameters).toHaveProperty('magento_store_id');
    });

    test('sends the product of a product page', async function ({page}) {
        await configureNewRelic(page, theme);
        await openPage(page, TEST_PRODUCT_URL);

        const calls = await getRecordedCalls(page);
        // A URL rewrite first dispatches a forward without route, New Relic uses the last transaction name
        expect(getCallArguments(calls, 'newrelic_name_transaction').at(-1)).toEqual(['catalog/product/view']);

        const parameters = getCustomParameters(calls);
        expect(parameters['magento_product_sku']).toBe(TEST_PRODUCT.sku);
        expect(parameters['magento_product_name']).toBe(TEST_PRODUCT.name);
        expect(parameters).toHaveProperty('magento_product_id');
    });

    test('does not send the customer ID by default', async function ({page}) {
        await configureNewRelic(page, theme, {'newrelic2/settings/real_user_monitoring': 1});
        await openPage(page);

        const calls = await getRecordedCalls(page);
        expect(getCustomParameters(calls)).not.toHaveProperty('magento_customer_id');
        expect(getCallArguments(calls, 'newrelic_set_user_attributes')).toEqual([]);
    });

    test('sends guest as customer ID when enabled', async function ({page}) {
        await configureNewRelic(page, theme, {
            'newrelic2/settings/real_user_monitoring': 1,
            'newrelic2/settings/send_customer_id': 1,
        });
        await openPage(page);

        const calls = await getRecordedCalls(page);
        expect(getCustomParameters(calls)['magento_customer_id']).toBe('guest');
        expect(getCallArguments(calls, 'newrelic_set_user_attributes')).toEqual([['guest', '', '']]);
    });

    test('tracks rendered blocks only when enabled', async function ({page}) {
        await configureNewRelic(page, theme);
        await openPage(page);
        let blockNames = Object.keys(getCustomParameters(await getRecordedCalls(page)))
            .filter(name => name.startsWith('block::'));
        expect(blockNames).toEqual([]);

        await configureNewRelic(page, theme, {'newrelic2/settings/track_blocks': 1});
        await openPage(page);
        blockNames = Object.keys(getCustomParameters(await getRecordedCalls(page)))
            .filter(name => name.startsWith('block::'));
        expect(blockNames.length).toBeGreaterThan(0);
        expect(blockNames).toContain('block::head.additional');
    });

    test('tracks nothing when the module is disabled', async function ({page}) {
        await configureNewRelic(page, theme, {'newrelic2/settings/enabled': 0});
        await openPage(page);

        expect(await getRecordedCalls(page)).toEqual([]);
    });
}
