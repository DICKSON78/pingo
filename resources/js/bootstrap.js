import axios from 'axios';
import { route as ziggyRoute } from 'ziggy-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Resolve named routes on the client using the routes exposed by `@routes`.
 *
 * @param {string} name
 * @param {Record<string, unknown>|Array<unknown>} [params]
 * @param {boolean} [absolute]
 */
window.route = (name, params, absolute) => ziggyRoute(name, params, absolute, window.Ziggy);
