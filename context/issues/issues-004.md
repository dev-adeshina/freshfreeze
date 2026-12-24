Internal Server Error

Copy as Markdown
Illuminate\Contracts\Container\BindingResolutionException
vendor/laravel/framework/src/Illuminate/Container/Container.php:1159
Target class [AdminNotificationController] does not exist.

LARAVEL
13.48.0
PHP
8.5.12
UNHANDLED
CODE 0
500
GET
http://localhost:8000/admin/notifications

Exception trace
1 previous exception
10 vendor frames

Illuminate\Pipeline\Pipeline->{closure:Illuminate\Pipeline\Pipeline::prepareDestination():179}(object(Illuminate\Http\Request))
app/Http/Middleware/EnsureAccountType.php:35

30
31        if (! $expected || $user->account_type !== $expected || ! $user->is_active) {
32            abort(403, 'This action is unauthorized.');
33        }
34
35        return $next($request);
36    }
37}
38
59 vendor frames

Illuminate\Foundation\Application->handleRequest(object(Illuminate\Http\Request))
public/index.php:20

1 vendor frame

Previous exception
ReflectionException
Class "AdminNotificationController" does not exist


Queries
1-2 of 2
mysql
select * from `sessions` where `id` = 'etZ8QlZObI6V9dk4dgNJgyC9WsxJxOeybj4pgjgz' limit 1
0.97ms
mysql
select * from `users` where `id` = 6 limit 1
0.23ms
Headers
host
localhost:8000
connection
keep-alive
sec-ch-ua-platform
"Linux"
x-xsrf-token
eyJpdiI6Im01aHU4dWdiakx1V0JPZFFsS25pVUE9PSIsInZhbHVlIjoic3lFUkphWDNYbHBtMEtaajAzVjFZTUFMT0ZHU0JGQ044b2pIYkIrVjB4OTM1VDh1OFYvVnozRXFVOFR1b254Vk1ubVdpaGRRaXZmTGFLVG9IVGQ3aWcyOS81b3dSQ1djWGU1VllpM1FaR1RyRk9qQnNQeUFaZjRoeGI3OVlkY0oiLCJtYWMiOiI3YzgwMDAzMjJkNDg1OTMzMThhMDIyNTdmNmU4ZmZhNzllM2EyNmNlZmJhNzU0YWYxY2I1ZThjNWNiMzE1OTY2IiwidGFnIjoiIn0=
x-inertia-version
3070daac7067a56469267997f5a5bce1
sec-ch-ua
"Google Chrome";v="159", "Not/A)Brand";v="8", "Chromium";v="159"
x-inertia
true
sec-ch-ua-mobile
?0
x-requested-with
XMLHttpRequest
user-agent
Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36
accept
text/html, application/xhtml+xml
sec-fetch-site
same-origin
sec-fetch-mode
cors
sec-fetch-dest
empty
referer
http://localhost:8000/admin/staff
accept-encoding
gzip, deflate, br, zstd
accept-language
en-US,en;q=0.9
cookie
appearance=system; XSRF-TOKEN=eyJpdiI6Im01aHU4dWdiakx1V0JPZFFsS25pVUE9PSIsInZhbHVlIjoic3lFUkphWDNYbHBtMEtaajAzVjFZTUFMT0ZHU0JGQ044b2pIYkIrVjB4OTM1VDh1OFYvVnozRXFVOFR1b254Vk1ubVdpaGRRaXZmTGFLVG9IVGQ3aWcyOS81b3dSQ1djWGU1VllpM1FaR1RyRk9qQnNQeUFaZjRoeGI3OVlkY0oiLCJtYWMiOiI3YzgwMDAzMjJkNDg1OTMzMThhMDIyNTdmNmU4ZmZhNzllM2EyNmNlZmJhNzU0YWYxY2I1ZThjNWNiMzE1OTY2IiwidGFnIjoiIn0%3D; laravel-session=eyJpdiI6ImJHL0gwbXQwNWJQeEVETEg0SWYzS1E9PSIsInZhbHVlIjoiL0YyWndwYlhObWZzeTFkSWsvZ1Q1ZzlnR1dVSDZhZTdzQUxOdVowRjFIN3NMcDlsRisxT0ZCMHRseUZnWHY3eitBU2VGQTkzMDJ2ZXJGMytGRVovcVkxeHRhM2pkL0V3bzdoUHhUZGlaaHBFd0ozaEZNRTlOSFdzSk9nQzdDcFUiLCJtYWMiOiIwYjQ3NDYxYjllYTY0MTU5ZDcxNTAwNWQzNTllNGY1ZWZiZDQ4NTRhZWJlYjc1NzgwNzVhNzQ5OGNhMjM1YTEwIiwidGFnIjoiIn0%3D
Body
// No request body
Routing
controller
AdminNotificationController@index
route name
admin.notifications.index
middleware
web, auth:staff, account.type:staff
Routing parameters
// No routing parameters
