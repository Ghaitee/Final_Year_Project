<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Repositories\UserRepository;

final class AuthController extends ApiController
{
    public function register(): never
    {
        $this->respond(function (): array {
            $data = Request::body();
            $errors = Validator::validate($data, [
                'first_name' => 'required|string|max:80',
                'last_name' => 'required|string|max:80',
                'email' => 'required|email|max:190',
                'phone' => 'max:30',
                'password' => 'required|string|min:8|max:72',
                'password_confirmation' => 'required|same:password',
                'role' => 'required|in:customer,owner',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Please correct the highlighted fields.', 422, $errors);
            }

            if (UserRepository::findByEmail((string) $data['email']) !== null) {
                throw new ApiException(
                    'EMAIL_TAKEN',
                    'An account with that email already exists.',
                    422,
                    ['email' => ['This email is already registered.']]
                );
            }

            $userId = UserRepository::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'role' => $data['role'],
                'status' => 'active',
            ]);

            $user = UserRepository::findById($userId);

            if ($user === null) {
                throw new ApiException('REGISTRATION_FAILED', 'The account could not be created.', 500);
            }

            Auth::login($user);
            $token = Auth::createToken($userId);

            return [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => 7 * 24 * 60 * 60,
                'home' => role_home($user['role']),
            ];
        }, 201, 'Account created successfully.');
    }

    public function login(): never
    {
        $this->respond(function (): array {
            $data = Request::body();
            $errors = Validator::validate($data, [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Enter your email and password.', 422, $errors);
            }

            $user = UserRepository::findByEmail((string) $data['email']);

            if ($user === null || !password_verify((string) $data['password'], (string) $user['password_hash'])) {
                throw new ApiException('INVALID_CREDENTIALS', 'Email or password is incorrect.', 401);
            }

            if ($user['status'] === 'suspended') {
                throw new ApiException('ACCOUNT_SUSPENDED', 'This account has been suspended. Contact the platform administrator.', 403);
            }

            if ($user['status'] !== 'active') {
                throw new ApiException('ACCOUNT_INACTIVE', 'This account is not active yet.', 403);
            }

            unset($user['password_hash']);

            Auth::login($user);
            $token = Auth::createToken((int) $user['id']);

            return [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => 7 * 24 * 60 * 60,
                'home' => role_home($user['role']),
            ];
        }, 200, 'Welcome back.');
    }

    public function me(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi();

            return [
                'user' => $user,
                'home' => role_home($user['role']),
                'permissions' => [
                    'is_customer' => $user['role'] === 'customer',
                    'is_owner' => $user['role'] === 'owner',
                    'is_admin' => $user['role'] === 'admin',
                ],
            ];
        });
    }

    public function logout(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi();
            Auth::logout();

            return ['logged_out' => true];
        }, 200, 'You have been logged out.');
    }
}
