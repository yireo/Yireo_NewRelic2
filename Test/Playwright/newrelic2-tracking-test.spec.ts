import {test, LUMA_THEME} from './lib/newrelic2';
import {defineNewRelic2TrackingTests} from './lib/newrelic2-tests';

test.describe('New Relic tracking (Luma)', function () {
    defineNewRelic2TrackingTests(LUMA_THEME);
});
