<?php

class Router
{
    /**
     * Map of route paths to [Controller File Relative to app/controller/, ClassName, MethodName]
     */
    private array $routes = [
        // =========================================================================
        // ACTIVE ROUTES
        // =========================================================================
        'home'                           => ['home/home.php', 'Home', 'home'],
        'example'                        => ['example/example.php', 'Example', 'index'],
        'auth'                           => ['auth/auth.php', 'Auth', 'index'],
        'auth/login'                     => ['auth/auth.php', 'Auth', 'login'],
        'auth/logout'                    => ['auth/auth.php', 'Auth', 'logout'],
        'dashboard'                        => ['dashboard/dashboard.php', 'Dashboard', 'index'],
        'dashboard/maqra'                  => ['dashboard/maqra.php', 'Maqra', 'index'],
        'dashboard/maqra/create'           => ['dashboard/maqra.php', 'Maqra', 'create'],
        'dashboard/maqra/store'            => ['dashboard/maqra.php', 'Maqra', 'store'],
        'dashboard/maqra/{id}/edit'        => ['dashboard/maqra.php', 'Maqra', 'edit'],
        'dashboard/maqra/{id}/update'      => ['dashboard/maqra.php', 'Maqra', 'update'],
        'dashboard/maqra/{id}/toggle'      => ['dashboard/maqra.php', 'Maqra', 'toggle'],
        'dashboard/maqra/{id}/delete'      => ['dashboard/maqra.php', 'Maqra', 'delete'],
        'maqra-display'                    => ['maqra_display/maqra_display.php', 'MaqraDisplay', 'index'],
        'maqra-display/login'              => ['maqra_display/maqra_display.php', 'MaqraDisplay', 'login'],
        'maqra-display/show'               => ['maqra_display/maqra_display.php', 'MaqraDisplay', 'show'],
        'maqra-display/logout'             => ['maqra_display/maqra_display.php', 'MaqraDisplay', 'logout'],
        'dashboard/events'                        => ['dashboard/events.php', 'Events', 'index'],
        'dashboard/events/store'                  => ['dashboard/events.php', 'Events', 'store'],
        'dashboard/events/{id}/update'            => ['dashboard/events.php', 'Events', 'update'],
        'dashboard/events/{id}/delete'            => ['dashboard/events.php', 'Events', 'delete'],
        'dashboard/events/{id}/prepare'           => ['dashboard/event_prepare.php', 'EventPrepare', 'index'],
        'dashboard/events/{id}/prepare/info'      => ['dashboard/event_prepare.php', 'EventPrepare', 'saveInfo'],
        'dashboard/events/{id}/prepare/categories'=> ['dashboard/event_prepare.php', 'EventPrepare', 'saveCategories'],
        'dashboard/events/{id}/prepare/judges'    => ['dashboard/event_prepare.php', 'EventPrepare', 'saveJudges'],
        'dashboard/events/{id}/prepare/status'    => ['dashboard/event_prepare.php', 'EventPrepare', 'saveStatus'],
        'dashboard/events/regions'             => ['dashboard/regions.php', 'Regions', 'index'],
        'dashboard/events/regions/store'       => ['dashboard/regions.php', 'Regions', 'store'],
        'dashboard/events/regions/{id}/update' => ['dashboard/regions.php', 'Regions', 'update'],
        'dashboard/events/regions/{id}/toggle' => ['dashboard/regions.php', 'Regions', 'toggle'],
        'dashboard/events/regions/{id}/delete' => ['dashboard/regions.php', 'Regions', 'delete'],
        'dashboard/events/branches'            => ['dashboard/branches.php', 'Branches', 'index'],
        'dashboard/events/branches/store'      => ['dashboard/branches.php', 'Branches', 'storeBranch'],
        'dashboard/events/branches/{id}/update'=> ['dashboard/branches.php', 'Branches', 'updateBranch'],
        'dashboard/events/branches/{id}/delete'=> ['dashboard/branches.php', 'Branches', 'deleteBranch'],
        'dashboard/events/categories/store'       => ['dashboard/branches.php', 'Branches', 'storeCategory'],
        'dashboard/events/categories/{id}/update' => ['dashboard/branches.php', 'Branches', 'updateCategory'],
        'dashboard/events/categories/{id}/delete' => ['dashboard/branches.php', 'Branches', 'deleteCategory'],
        'dashboard/events/judges'              => ['dashboard/judges.php', 'Judges', 'index'],
        'dashboard/events/judges/store'        => ['dashboard/judges.php', 'Judges', 'store'],
        'dashboard/events/judges/{id}/update'  => ['dashboard/judges.php', 'Judges', 'update'],
        'dashboard/events/judges/{id}/toggle'  => ['dashboard/judges.php', 'Judges', 'toggle'],
        'dashboard/events/judges/{id}/delete'  => ['dashboard/judges.php', 'Judges', 'delete'],
        'dashboard/events/schedules'              => ['dashboard/schedules.php', 'Schedules', 'index'],
        'dashboard/events/venues/store'           => ['dashboard/schedules.php', 'Schedules', 'storeVenue'],
        'dashboard/events/venues/{id}/update'     => ['dashboard/schedules.php', 'Schedules', 'updateVenue'],
        'dashboard/events/venues/{id}/delete'     => ['dashboard/schedules.php', 'Schedules', 'deleteVenue'],
        'dashboard/events/schedules/store'        => ['dashboard/schedules.php', 'Schedules', 'storeSchedule'],
        'dashboard/events/schedules/{id}/update'  => ['dashboard/schedules.php', 'Schedules', 'updateSchedule'],
        'dashboard/events/schedules/{id}/delete'  => ['dashboard/schedules.php', 'Schedules', 'deleteSchedule'],
        'dashboard/events/schedules/{id}/judges'  => ['dashboard/schedules.php', 'Schedules', 'assignJudges'],
        'dashboard/participants'           => ['dashboard/participants.php', 'Participants', 'index'],
        'dashboard/participants/store'     => ['dashboard/participants.php', 'Participants', 'store'],
        'dashboard/participants/{id}/update' => ['dashboard/participants.php', 'Participants', 'update'],
        'dashboard/participants/{id}/verify' => ['dashboard/participants.php', 'Participants', 'verify'],
        'dashboard/participants/{id}/delete' => ['dashboard/participants.php', 'Participants', 'delete'],
        'dashboard/users'                  => ['dashboard/users.php', 'Users', 'index'],
        'dashboard/users/store'          => ['dashboard/users.php', 'Users', 'store'],
        'dashboard/users/{id}/update'    => ['dashboard/users.php', 'Users', 'update'],
        'dashboard/users/{id}/toggle'    => ['dashboard/users.php', 'Users', 'toggle'],
        'dashboard/users/{id}/delete'    => ['dashboard/users.php', 'Users', 'delete'],

        // =========================================================================
        // EXAMPLES FOR COMMON ROUTING SCENARIOS (Uncomment and adapt as needed)
        // =========================================================================
        //
        // 1. Simple Exact Route:
        //    URL: /about
        //    'about' => ['about/about.php', 'About', 'index'],
        //
        // 2. Nested Module Route:
        //    URL: /dashboard/analytics
        //    'dashboard/analytics' => ['dashboard/analytics.php', 'Analytics', 'view'],
        //
        // 3. Auth & Action Endpoints:
        //    URL: /login
        //    URL: /logout
        //    'login'  => ['auth/login.php', 'Login', 'loginPage'],
        //    'logout' => ['auth/login.php', 'Login', 'logout'],
        //
        // 4. Single Dynamic Parameter (Slug or Numeric ID):
        //    URL: /news/breaking-update -> Method receives: function show(string $slug)
        //    URL: /user/42              -> Method receives: function profile(string $id)
        //    'news/{slug}' => ['news/news.php', 'News', 'show'],
        //    'user/{id}'   => ['user/user.php', 'User', 'profile'],
        //
        // 5. Multiple Dynamic Parameters:
        //    URL: /article/tech/ai-trends -> Method receives: function view(string $category, string $slug)
        //    'article/{category}/{slug}' => ['article/article.php', 'Article', 'view'],
        //
        // 6. Action on a Parameterized Resource:
        //    URL: /post/99/edit -> Method receives: function edit(string $id)
        //    'post/{id}/edit' => ['post/post.php', 'Post', 'edit'],
    ];

    public function load(string $request, array $cliParams = []): void
    {
        // 1. Ensure base Controller is available before loading child controllers
        require_once BASEPATH . '/core/controller.php';

        // 2. Check for exact route match
        if (isset($this->routes[$request])) {
            [$file, $class, $method] = $this->routes[$request];
            $this->dispatch($file, $class, $method, $cliParams);
            return;
        }

        // 3. Check for dynamic pattern routes (e.g., news/{slug})
        foreach ($this->routes as $pattern => $handler) {
            if (str_contains($pattern, '{')) {
                $regex = '#^' . preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $pattern) . '$#';
                if (preg_match($regex, $request, $matches)) {
                    array_shift($matches); // Remove the full match
                    [$file, $class, $method] = $handler;
                    $params = !empty($cliParams) ? array_merge($matches, $cliParams) : $matches;
                    $this->dispatch($file, $class, $method, $params);
                    return;
                }
            }
        }

        // 4. Fallback 404
        $this->notFound();
    }

    private function dispatch(string $file, string $class, string $method, array $params = []): void
    {
        $filePath = BASEPATH . '/app/controller/' . $file;
        if (!file_exists($filePath)) {
            $this->notFound("Controller file [{$file}] not found.");
            return;
        }

        require_once $filePath;

        if (!class_exists($class)) {
            $this->notFound("Class [{$class}] not found in file [{$file}].");
            return;
        }

        $instance = new $class();

        if (!method_exists($instance, $method)) {
            $this->notFound("Method [{$method}] not found in [{$class}].");
            return;
        }

        // Call method with unpacked parameters
        $instance->$method(...$params);
    }

    private function notFound(string $message = 'Page not found'): void
    {
        http_response_code(404);
        echo $message;
    }
}
