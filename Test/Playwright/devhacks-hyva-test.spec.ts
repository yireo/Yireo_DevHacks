import {test, HYVA_THEME} from './lib/devhacks';
import {defineDevHacksTests} from './lib/devhacks-tests';

test.describe('DevHacks (Hyva)', function () {
    defineDevHacksTests(HYVA_THEME);
});
