Changelog
=========

* 2.1.0
  * Errors in `routes()` are no longer reported as cache failures
  * `FailedRouteCacheException` names what cannot be serialized
  * Optional cache key argument in `CachedRoutingMiddleware`
  * New `cached_routing check` command (requires loading the plugin)
  * README: what a cache hit skips and how to operate the cache

* 2.0.0
  * Upgraded to CakePHP 5.0.0

* 1.0.0
  * Extracted from current logic in RoutingMiddleware
  