import {test, LUMA_THEME} from './lib/newrelic2';
import {defineNewRelic2RumTests} from './lib/newrelic2-tests';

test.describe('New Relic RUM (Luma)', function () {
    defineNewRelic2RumTests(LUMA_THEME);
});
