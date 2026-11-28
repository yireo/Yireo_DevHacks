import {test, LUMA_THEME} from './lib/devhacks';
import {defineDevHacksTests} from './lib/devhacks-tests';

test.describe('DevHacks (Luma)', function () {
    defineDevHacksTests(LUMA_THEME);
});
