/** A signal that gives up after a while. AbortSignal.timeout does the same, but phones from 2022 and earlier lack it. */
export function timeLimit(milliseconds, controller = new AbortController()) {
  setTimeout(() => controller.abort(new DOMException('Timed out', 'TimeoutError')), milliseconds);
  return controller.signal;
}
