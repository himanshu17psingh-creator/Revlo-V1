const CACHE_NAME = "revlo-static-v4";

/*
|--------------------------------------------------------------------------
| Revlo Service Worker
|--------------------------------------------------------------------------
| Application scope:
|   /rev/
|
| Production caching policy:
|
| CACHED:
|   - Public homepage
|   - Public login page
|   - CSS
|   - JavaScript
|   - Images
|   - Fonts
|   - Manifest
|
| NOT CACHED:
|   - Dashboard PHP pages
|   - API responses
|   - Authenticated/user-specific data
|   - Uploads
|   - Database responses
|   - Dynamic application data
|   - External resources
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| INSTALL
|--------------------------------------------------------------------------
*/

self.addEventListener("install", function (event) {

    console.log(
        "[Revlo SW] Installing:",
        CACHE_NAME
    );


    event.waitUntil(

        caches.open(CACHE_NAME)

            .then(function (cache) {

                /*
                 * Pre-cache only the public pages.
                 *
                 * This ensures the homepage and login page
                 * are available offline after installation.
                 */

                const scopeUrl =
                    new URL(
                        self.registration.scope
                    );

                const homepage =
                    new URL(
                        "./",
                        scopeUrl
                    ).href;

                const loginPage =
                    new URL(
                        "login.php",
                        scopeUrl
                    ).href;


                return Promise.allSettled([

                    fetch(homepage)
                        .then(function (response) {

                            if (response.ok) {

                                return cache.put(
                                    homepage,
                                    response
                                );

                            }

                        }),

                    fetch(loginPage)
                        .then(function (response) {

                            if (response.ok) {

                                return cache.put(
                                    loginPage,
                                    response
                                );

                            }

                        })

                ]);

            })

            .then(function () {

                /*
                 * Activate the new service worker
                 * immediately.
                 */

                return self.skipWaiting();

            })

    );

});


/*
|--------------------------------------------------------------------------
| ACTIVATE
|--------------------------------------------------------------------------
*/

self.addEventListener("activate", function (event) {

    console.log(
        "[Revlo SW] Activating:",
        CACHE_NAME
    );


    event.waitUntil(

        caches.keys()

            .then(function (cacheNames) {

                return Promise.all(

                    cacheNames.map(function (cacheName) {

                        /*
                         * Remove every old Revlo cache.
                         */

                        if (cacheName !== CACHE_NAME) {

                            console.log(
                                "[Revlo SW] Removing old cache:",
                                cacheName
                            );

                            return caches.delete(
                                cacheName
                            );

                        }


                        return Promise.resolve(false);

                    })

                );

            })

            .then(function () {

                /*
                 * Take control of currently open pages.
                 */

                return self.clients.claim();

            })

    );

});


/*
|--------------------------------------------------------------------------
| FETCH
|--------------------------------------------------------------------------
*/

self.addEventListener("fetch", function (event) {

    const request = event.request;


    /*
     * Only GET requests are handled.
     *
     * POST / PUT / DELETE etc.
     * always go directly to the server.
     */

    if (request.method !== "GET") {

        return;

    }


    const url =
        new URL(
            request.url
        );


    /*
     * Only handle requests belonging to
     * Revlo's own origin.
     *
     * External resources are untouched.
     */

    if (url.origin !== self.location.origin) {

        return;

    }


    /*
    |--------------------------------------------------------------------------
    | DETERMINE REVLO SCOPE
    |--------------------------------------------------------------------------
    */

    const scopeUrl =
        new URL(
            self.registration.scope
        );


    const scopePath =
        scopeUrl.pathname;


    /*
    |--------------------------------------------------------------------------
    | PUBLIC PAGE NAVIGATION
    |--------------------------------------------------------------------------
    |
    | Public pages:
    |
    |   /rev/
    |   /rev/index.php
    |   /rev/login.php
    |
    |--------------------------------------------------------------------------
    */

    if (request.mode === "navigate") {

        const requestPath =
            url.pathname;


        const homepagePath =
            scopePath;


        const homepageIndexPath =
            scopePath + "index.php";


        const loginPath =
            scopePath + "login.php";


        const isHomepage =
            requestPath === homepagePath ||
            requestPath === homepageIndexPath;


        const isLogin =
            requestPath === loginPath;


        /*
         * Only public pages are handled.
         */

        if (isHomepage || isLogin) {

            event.respondWith(

                fetch(request)

                    .then(function (response) {

                        /*
                         * Only cache successful responses.
                         */

                        if (response.ok) {

                            const responseClone =
                                response.clone();


                            caches.open(CACHE_NAME)

                                .then(function (cache) {

                                    /*
                                     * Store the exact requested URL.
                                     */

                                    cache.put(
                                        request,
                                        responseClone
                                    );


                                    /*
                                     * Keep both homepage URLs
                                     * available offline.
                                     *
                                     * /rev/
                                     * /rev/index.php
                                     */

                                    if (isHomepage) {

                                        cache.put(
                                            homepagePath,
                                            response.clone()
                                        );

                                        cache.put(
                                            homepageIndexPath,
                                            response.clone()
                                        );

                                    }

                                });

                        }


                        return response;

                    })

                    .catch(function () {

                        /*
                         * Network unavailable.
                         */

                        if (isHomepage) {

                            /*
                             * First try the exact request.
                             */

                            return caches.match(
                                request
                            )

                            .then(function (cachedResponse) {

                                if (cachedResponse) {

                                    return cachedResponse;

                                }


                                /*
                                 * If the exact request was not
                                 * cached, try the other homepage
                                 * URL.
                                 */

                                const alternateHomepage =
                                    requestPath === homepagePath
                                        ? homepageIndexPath
                                        : homepagePath;


                                return caches.match(
                                    alternateHomepage
                                );

                            });

                        }


                        /*
                         * Login page:
                         *
                         * Return its cached version.
                         */

                        if (isLogin) {

                            return caches.match(
                                request
                            );

                        }


                        /*
                         * Safety fallback.
                         */

                        return Response.error();

                    })

            );

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | PROTECTED / DYNAMIC PAGES
        |--------------------------------------------------------------------------
        |
        | Dashboard pages, authenticated pages and
        | other PHP pages are deliberately NOT intercepted.
        |
        | They always go directly to the server.
        |--------------------------------------------------------------------------
        */

        return;

    }


    /*
    |--------------------------------------------------------------------------
    | STATIC ASSETS
    |--------------------------------------------------------------------------
    |
    | Cached:
    |
    |   CSS
    |   JavaScript
    |   Images
    |   Fonts
    |   Manifest
    |
    | Strategy:
    |
    |   CACHE FIRST
    |   ↓
    |   NETWORK FALLBACK
    |
    |--------------------------------------------------------------------------
    */

    const isStaticAsset =

        request.destination === "style" ||

        request.destination === "script" ||

        request.destination === "image" ||

        request.destination === "font" ||

        request.destination === "manifest";


    if (isStaticAsset) {

        event.respondWith(

            caches.match(request)

                .then(function (cachedResponse) {

                    /*
                     * Asset exists in cache.
                     */

                    if (cachedResponse) {

                        return cachedResponse;

                    }


                    /*
                     * Asset does not exist in cache.
                     *
                     * Download it from the server.
                     */

                    return fetch(request)

                        .then(function (response) {

                            /*
                             * Only cache successful responses.
                             */

                            if (response.ok) {

                                const responseClone =
                                    response.clone();


                                caches.open(CACHE_NAME)

                                    .then(function (cache) {

                                        cache.put(
                                            request,
                                            responseClone
                                        );

                                    });

                            }


                            return response;

                        });

                })

        );

        return;

    }


    /*
    |--------------------------------------------------------------------------
    | EVERYTHING ELSE
    |--------------------------------------------------------------------------
    |
    | Deliberately untouched:
    |
    |   PHP endpoints
    |   APIs
    |   Database requests
    |   Uploads
    |   Authentication requests
    |   User-specific data
    |   Dynamic application data
    |
    |--------------------------------------------------------------------------
    */

});