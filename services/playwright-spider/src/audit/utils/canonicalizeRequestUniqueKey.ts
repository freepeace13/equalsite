import type { RequestOptions } from "crawlee";
import { Request } from "crawlee";

/**
 * SameDomain/SameHostname enqueue strategies treat http/https and www/non-www
 * as equivalent, but Crawlee's default uniqueKey does not - so the same page
 * reached via two href forms (e.g. seed uses https://example.com, a nav link
 * uses https://www.example.com/) would enqueue as two separate requests.
 * Canonicalize scheme + host before computing the uniqueKey so those collapse
 * to one request, without changing the actual URL that gets navigated to.
 * Start URLs need the same treatment, or a link back to the start page scans it twice.
 */
export const canonicalizeRequestUniqueKey = (request: RequestOptions): RequestOptions => {
    const url = new URL(request.url);
    url.protocol = 'https:';
    url.hostname = url.hostname.replace(/^www\./, '');

    return {
        ...request,
        uniqueKey: Request.computeUniqueKey({ url: url.href, method: 'GET' }),
    };
};
