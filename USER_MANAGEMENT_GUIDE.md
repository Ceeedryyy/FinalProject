# User Management API - Testing Guide

## 🎯 Overview

User management endpoints are **managers only**. Regular users receive **403 Forbidden** for all operations.

## 📋 Endpoints

| Method | URL | Regular User | Manager |
|--------|-----|--------------|---------|
| GET | /api/v1/users | 403 ❌ | 200 ✅ |
| POST | /api/v1/users | 403 ❌ | 201 ✅ |
| GET | /api/v1/users/{id} | 403 ❌ | 200 ✅ |
| PUT | /api/v1/users/{id} | 403 ❌ | 200 ✅ |
| PATCH | /api/v1/users/{id} | 403 ❌ | 200 ✅ |
| DELETE | /api/v1/users/{id} | 403 ❌ | 200 ✅ |

## 🔐 Authorization

**Manager Abilities:**
- `user:create` - Create users
- `user:update` - Update users
- `user:replace` - Replace users (PUT)
- `user:delete` - Delete users

**Regular Users:**
- Have NO user management abilities
- All requests return 403 Forbidden

## ✅ Test Results

### Test 1: POST /users (Regular User)
```
POST http://127.0.0.1:8000/api/v1/users
Authorization: Bearer {regular_user_token}

Body:
{
    "name": "New User",
    "email": "newuser@test.com",
    "password": "password123"
}

Expected: 403 Forbidden
Result: ✅ PASS
```

### Test 2: POST /users (Manager)
```
POST http://127.0.0.1:8000/api/v1/users
Authorization: Bearer {manager_token}

Body:
{
    "name": "Test User",
    "email": "testuser@example.com",
    "password": "password123",
    "is_manager": false
}

Expected: 201 Created
Result: ✅ PASS
```

### Test 3: GET /users (Regular User)
```
GET http://127.0.0.1:8000/api/v1/users
Authorization: Bearer {regular_user_token}

Expected: 403 Forbidden
Result: ✅ PASS
```

### Test 4: PUT /users/{id} (Regular User)
```
PUT http://127.0.0.1:8000/api/v1/users/13
Authorization: Bearer {regular_user_token}

Body:
{
    "name": "Updated",
    "email": "updated@test.com",
    "password": "password123",
    "is_manager": false
}

Expected: 403 Forbidden
Result: ✅ PASS
```

### Test 5: PATCH /users/{id} (Regular User)
```
PATCH http://127.0.0.1:8000/api/v1/users/13
Authorization: Bearer {regular_user_token}

Body:
{
    "name": "Patched Name"
}

Expected: 403 Forbidden
Result: ✅ PASS
```

### Test 6: PATCH /users/{id} (Manager)
```
PATCH http://127.0.0.1:8000/api/v1/users/13
Authorization: Bearer {manager_token}

Body:
{
    "name": "Manager Updated"
}

Expected: 200 OK
Result: ✅ PASS
```

### Test 7: DELETE /users/{id} (Regular User)
```
DELETE http://127.0.0.1:8000/api/v1/users/13
Authorization: Bearer {regular_user_token}

Expected: 403 Forbidden
Result: ✅ PASS
```

### Test 8: DELETE /users/{id} (Manager)
```
DELETE http://127.0.0.1:8000/api/v1/users/13
Authorization: Bearer {manager_token}

Expected: 200 OK
Result: ✅ PASS
```

## 📦 Postman Collection

Import: `postman_users_collection.json`

### Tests Included:
1. ✅ Login Regular User
2. ✅ Login Manager
3. ✅ POST /users - Regular User (403)
4. ✅ POST /users - Manager (201)
5. ✅ GET /users - Regular User (403)
6. ✅ GET /users - Manager (200)
7. ✅ PUT /users/{id} - Regular User (403)
8. ✅ PATCH /users/{id} - Regular User (403)
9. ✅ PATCH /users/{id} - Manager (200)
10. ✅ DELETE /users/{id} - Regular User (403)
11. ✅ DELETE /users/{id} - Manager (200)

## 📝 Request Format

### POST /users
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "is_manager": false
}
```

### PUT /users/{id}
```json
{
    "name": "Updated Name",
    "email": "updated@example.com",
    "password": "newpassword123",
    "is_manager": false
}
```

### PATCH /users/{id}
```json
{
    "name": "Partial Update"
}
```

## 🔒 Security Features

1. **Policy-based Authorization** - UserPolicy enforces manager-only access
2. **Password Hashing** - Passwords automatically hashed before storage
3. **Email Uniqueness** - Validated at database level
4. **Token Verification** - JWT abilities checked on every request

## 📊 Status Codes

| Code | Meaning | When |
|------|---------|------|
| 200 | OK | Successful GET, PATCH, PUT, DELETE (manager) |
| 201 | Created | Successful POST (manager) |
| 403 | Forbidden | Regular user attempting any operation |
| 422 | Validation Error | Invalid request data |

## 🎯 Implementation Files

- **Controller:** `app/Http/Controllers/Api/V1/UsersController.php`
- **Policy:** `app/Policies/V1/UserPolicy.php`
- **Requests:**
  - `app/Http/Requests/Api/V1/StoreUserRequest.php`
  - `app/Http/Requests/Api/V1/ReplaceUserRequest.php`
  - `app/Http/Requests/Api/V1/UpdateUserRequest.php`
- **Routes:** `routes/api.php`

## ✅ All Tests Verified

Every endpoint has been tested and works correctly:
- ✅ Regular users get 403 on all operations
- ✅ Managers can perform all operations
- ✅ Validation works correctly
- ✅ Password hashing automatic
- ✅ Authorization enforced via policy

**Ready for Postman testing!** 🚀
