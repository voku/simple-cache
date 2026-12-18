# Changelog 6.1.2 (2026-12-18)

- fix: the Composer dist archive no longer ships "infection.json.dist", "phpstan.neon" and "renovate.json"

# Changelog 6.1.1 (2026-12-14)

- fix race condition in file-based adapters (`AdapterFileSimple`, `AdapterFile`, `AdapterOpCache`): no more `unlink(): No such file or directory` warning when a concurrent process already removed the same cache file (e.g. two requests expiring the same entry)
- real delete failures (e.g. missing permissions) are still reported, now as `E_USER_WARNING` instead of `E_WARNING`

# Changelog 6.1.0 (2026-04-24)

- add `removeItems(pattern)` for regex-based granular cache invalidation
- fix `getAllKeys()` for `AdapterFileAbstract`, `AdapterOpCache`, `AdapterMemcache`, and `AdapterXcache`

# Changelog 6.0.0 (2026-04-21)

- add support for "psr/simple-cache" v3

# Changelog 5.0.0 (2025-10-29)

- fix php 8.4 deprecation warnings from parameters with default null values 

# Changelog 4.1.0 (2020-03-15)

- "Cache" -> add "getAdapter()" & "getSerializer()"
- "AdapterArray" -> add "getStaticValues()" & "getStaticKeys()"

# Changelog 4.0.5 (2020-03-15)

- fix "symfony/var-exporter" for OpCache

# Changelog 4.0.4 (2020-03-15)

- use "symfony/var-exporter" for OpCache 
   
   -> better performance, because we don't need to serialize the data
   
   -> but it's optional, because it required PHP >= 7.1 

# Changelog 4.0.3 (2019-11-18)

- "iSerializer" -> add "getName()"
- fix usage of "file_put_contents"
- fix errors from php 7.4
- fix return of "CacheChain" (return true, if one cache-instance was successfully)


# Changelog 4.0.2 (2019-04-23)

- fix errors reported by phpstan (level 7)
- fix for APC(u) + CLI usage
- fix & new tests for "CacheChain" -> now accepts Cache objects instead of "iCache"


# Changelog 4.0.1 (2019-03-03)

- hide "warning" about Zend OPcache API is restricted by "restrict_api"


# Changelog 4.0.0 (2019-02-24)

- add "CacheAdapterAutoManager"
- fix typos in "CachePsr16" 
- "iCache->setItemToDate()" now accepts DateTimeInterface instead of DateTime


# Changelog 3.2.2 (2018-12-21)

- fix APC(u) detection for CLI usage


# Changelog 3.2.1 (2018-12-20)

- use phpcs fixer 


# Changelog 3.2.0 (2018-12-03)

- "AdapterOpCache" -> use "opcache_compile_file()"
- add "AdapterFileSimple" + tests
- "Cache" -> add the possibility to disable the cache behavior via constructor() -> "disableCacheGetParameter, useCheckForAdminSession, useCheckForServerIpIsClientIp, useCheckForDev"


# Changelog 3.1.1 (2018-01-07)

- "AdapterApcu" -> fixed php-warning from "apcu_clear_cache()"


# Changelog 3.1.0 (2018-01-07)

- "AdapterOpCache" -> added
- "AdapterFile" -> remove duplicate file-get code


# Changelog 3.0.2 (2017-12-14)

- "AdapterFile" -> fix php warning


# Chabgelog 3.0.1 (2017-12-01)

- fix return from the "CacheChain"-class
- update phpunit-config


# Changelog 3.0.0 (2017-11-25)

- drop support for PHP < 7.0
- use "strict_types"


# Changelog 2.4.0 (2017-10-06)

- add support for PSR-16