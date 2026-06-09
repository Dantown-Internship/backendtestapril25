<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Multi-Tenant Expense Management API',
    description: 'Sanctum-authenticated API for tenant-scoped expense and user management.'
)]
#[OA\Server(url: 'http://127.0.0.1:8000', description: 'Local server')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token'
)]
#[OA\Schema(
    schema: 'Company',
    required: ['id', 'name', 'email'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Acme Ltd'),
        new OA\Property(property: 'email', type: 'string', example: 'admin@acme.test'),
    ]
)]
#[OA\Schema(
    schema: 'User',
    required: ['id', 'company_id', 'name', 'email', 'role'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'company_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
        new OA\Property(property: 'email', type: 'string', example: 'jane@example.com'),
        new OA\Property(property: 'role', type: 'string', enum: ['Admin', 'Manager', 'Employee'], example: 'Admin'),
        new OA\Property(property: 'company', ref: '#/components/schemas/Company'),
    ]
)]
#[OA\Schema(
    schema: 'Expense',
    required: ['id', 'company_id', 'user_id', 'title', 'amount', 'category'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'company_id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Client lunch'),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 120.50),
        new OA\Property(property: 'category', type: 'string', example: 'Meals'),
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
    ]
)]
#[OA\Schema(
    schema: 'AuthResponse',
    properties: [
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
        new OA\Property(property: 'token', type: 'string', example: '1|plain-text-token'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'errors', type: 'object'),
    ]
)]
#[OA\Post(
    path: '/api/register',
    operationId: 'register',
    summary: 'Register a company admin',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['company_name', 'company_email', 'name', 'email', 'password'],
            properties: [
                new OA\Property(property: 'company_name', type: 'string', example: 'Acme Ltd'),
                new OA\Property(property: 'company_email', type: 'string', example: 'admin@acme.test'),
                new OA\Property(property: 'name', type: 'string', example: 'Admin User'),
                new OA\Property(property: 'email', type: 'string', example: 'admin@acme.test'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
    ]
)]
#[OA\Post(
    path: '/api/login',
    operationId: 'login',
    summary: 'Login and receive a Sanctum token',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'admin@acme.test'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 200, description: 'Authenticated', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
        new OA\Response(response: 422, description: 'Invalid credentials', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
    ]
)]
#[OA\Get(
    path: '/api/expenses',
    operationId: 'listExpenses',
    summary: 'List tenant expenses',
    security: [['sanctum' => []]],
    tags: ['Expenses'],
    parameters: [
        new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string'), example: 'Meals'),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100), example: 15),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1), example: 1),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Expense list'),
        new OA\Response(response: 401, description: 'Unauthenticated'),
    ]
)]
#[OA\Post(
    path: '/api/expenses',
    operationId: 'createExpense',
    summary: 'Create an expense',
    security: [['sanctum' => []]],
    tags: ['Expenses'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['title', 'amount', 'category'],
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Client lunch'),
                new OA\Property(property: 'amount', type: 'number', format: 'float', example: 120.50),
                new OA\Property(property: 'category', type: 'string', example: 'Meals'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/Expense')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
    ]
)]
#[OA\Put(
    path: '/api/expenses/{id}',
    operationId: 'updateExpense',
    summary: 'Update an expense',
    security: [['sanctum' => []]],
    tags: ['Expenses'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Client dinner'),
                new OA\Property(property: 'amount', type: 'number', format: 'float', example: 240.00),
                new OA\Property(property: 'category', type: 'string', example: 'Meals'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(ref: '#/components/schemas/Expense')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 403, description: 'Forbidden'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
#[OA\Delete(
    path: '/api/expenses/{id}',
    operationId: 'deleteExpense',
    summary: 'Delete an expense',
    security: [['sanctum' => []]],
    tags: ['Expenses'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 403, description: 'Forbidden'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
#[OA\Get(
    path: '/api/users',
    operationId: 'listUsers',
    summary: 'List tenant users',
    security: [['sanctum' => []]],
    tags: ['Users'],
    parameters: [
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1), example: 15),
    ],
    responses: [
        new OA\Response(response: 200, description: 'User list'),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 403, description: 'Forbidden'),
    ]
)]
#[OA\Post(
    path: '/api/users',
    operationId: 'createUser',
    summary: 'Create a tenant user',
    security: [['sanctum' => []]],
    tags: ['Users'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'role'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Manager User'),
                new OA\Property(property: 'email', type: 'string', example: 'manager@acme.test'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
                new OA\Property(property: 'role', type: 'string', enum: ['Admin', 'Manager', 'Employee'], example: 'Manager'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/User')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 403, description: 'Forbidden'),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
    ]
)]
#[OA\Put(
    path: '/api/users/{id}',
    operationId: 'updateUserRole',
    summary: 'Update a tenant user role',
    security: [['sanctum' => []]],
    tags: ['Users'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['role'],
            properties: [
                new OA\Property(property: 'role', type: 'string', enum: ['Admin', 'Manager', 'Employee'], example: 'Manager'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(ref: '#/components/schemas/User')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 403, description: 'Forbidden'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
class ExpenseApi {}
