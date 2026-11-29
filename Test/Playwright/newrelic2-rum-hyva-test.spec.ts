import {test, HYVA_THEME} from './lib/newrelic2';
import {defineNewRelic2RumTests} from './lib/newrelic2-tests';

test.describe('New Relic RUM (Hyva)', function () {
    defineNewRelic2RumTests(HYVA_THEME);
});
