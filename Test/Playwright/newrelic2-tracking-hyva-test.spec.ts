import {test, HYVA_THEME} from './lib/newrelic2';
import {defineNewRelic2TrackingTests} from './lib/newrelic2-tests';

test.describe('New Relic tracking (Hyva)', function () {
    defineNewRelic2TrackingTests(HYVA_THEME);
});
