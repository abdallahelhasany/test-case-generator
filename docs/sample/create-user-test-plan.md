# Test plan: Create user

`POST /api/users` - success status 201, rejected input 422.

## Fields

| Field | Type | Rules |
| --- | --- | --- |
| name | string | required, string, min:2, max:20 |
| email | email | required, email, max:60, unique |
| age | integer | required, integer, min:18, max:99 |
| role | enum | required, in:admin,editor,viewer |
| birthday | date | nullable, date_format:Y-m-d, after_or_equal:1950-01-01, before_or_equal:2008-12-31 |
| phone | phone | nullable, regex:/^\+?[0-9]{7,15}$/ |
| newsletter | boolean | nullable, boolean |

## Coverage

74 cases included, 0 excluded. 100% of applicable field and class cells are covered.

| Field | Valid | Boundary | Invalid | Missing |
| --- | --- | --- | --- | --- |
| name | 2 (covered) | 5 (covered) | 1 (thin) | 3 (covered) |
| email | 2 (covered) | 3 (covered) | 6 (covered) | 3 (covered) |
| age | 1 (thin) | 5 (covered) | 2 (covered) | 3 (covered) |
| role | 3 (covered) | n/a | 2 (covered) | 3 (covered) |
| birthday | 1 (thin) | 4 (covered) | 4 (covered) | 3 (covered) |
| phone | 2 (covered) | 4 (covered) | 2 (covered) | 3 (covered) |
| newsletter | 2 (covered) | n/a | 2 (covered) | 3 (covered) |

## Valid (13)

| # | Field | Case | Input | Expected | Status | Reason |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | name | typical valid value | `"Sample valu"` | accepted | 201 | a normal string value satisfies every constraint on name |
| 2 | name | Arabic text | `"عبدالله"` | accepted | 201 | length is counted in characters, so 7 Arabic characters fit |
| 3 | email | typical valid value | `"user@example.com"` | accepted | 201 | a normal email value satisfies every constraint on email |
| 4 | email | plus-tagged address | `"user+tag@example.com"` | accepted | 201 | a plus tag in the local part is a valid email |
| 5 | age | typical valid value | `58` | accepted | 201 | a normal integer value satisfies every constraint on age |
| 6 | role | allowed value "admin" | `"admin"` | accepted | 201 | "admin" is in the allowed set for role |
| 7 | role | allowed value "editor" | `"editor"` | accepted | 201 | "editor" is in the allowed set for role |
| 8 | role | allowed value "viewer" | `"viewer"` | accepted | 201 | "viewer" is in the allowed set for role |
| 9 | birthday | typical valid value | `"1979-07-02"` | accepted | 201 | a normal date value satisfies every constraint on birthday |
| 10 | phone | typical valid value | `"+201001234567"` | accepted | 201 | a normal phone value satisfies every constraint on phone |
| 11 | phone | national format without plus | `"01001234567"` | accepted | 201 | the leading plus is optional |
| 12 | newsletter | true | `true` | accepted | 201 | newsletter accepts true |
| 13 | newsletter | false | `false` | accepted | 201 | newsletter accepts false |

## Boundary (21)

| # | Field | Case | Input | Expected | Status | Reason |
| --- | --- | --- | --- | --- | --- | --- |
| 14 | name | just below the minimum: 1 character | `"a"` | rejected | 422 | 1 character is just below the minimum and falls outside the limits of name (minimum 2 characters, maximum 20 characters) |
| 15 | name | the minimum: 2 characters | `"aa"` | accepted | 201 | 2 characters is the minimum and still inside the limits of name (minimum 2 characters, maximum 20 characters) |
| 16 | name | just below the maximum: 19 characters | `"aaaaaaaaaaaaaaaaaaa"` | accepted | 201 | 19 characters is just below the maximum and still inside the limits of name (minimum 2 characters, maximum 20 characters) |
| 17 | name | the maximum: 20 characters | `"aaaaaaaaaaaaaaaaaaaa"` | accepted | 201 | 20 characters is the maximum and still inside the limits of name (minimum 2 characters, maximum 20 characters) |
| 18 | name | just above the maximum: 21 characters | `"aaaaaaaaaaaaaaaaaaaaa"` | rejected | 422 | 21 characters is just above the maximum and falls outside the limits of name (minimum 2 characters, maximum 20 characters) |
| 19 | email | just below the maximum: 59 characters | `"aaaaaaaaaaaa"... (59 characters)` | accepted | 201 | 59 characters is just below the maximum and still inside the limits of email (maximum 60 characters) |
| 20 | email | the maximum: 60 characters | `"aaaaaaaaaaaa"... (60 characters)` | accepted | 201 | 60 characters is the maximum and still inside the limits of email (maximum 60 characters) |
| 21 | email | just above the maximum: 61 characters | `"aaaaaaaaaaaa"... (61 characters)` | rejected | 422 | 61 characters is just above the maximum and falls outside the limits of email (maximum 60 characters) |
| 22 | age | just below the minimum: 17 | `17` | rejected | 422 | 17 is just below the minimum and falls outside the limits of age (minimum 18, maximum 99) |
| 23 | age | the minimum: 18 | `18` | accepted | 201 | 18 is the minimum and still inside the limits of age (minimum 18, maximum 99) |
| 24 | age | just below the maximum: 98 | `98` | accepted | 201 | 98 is just below the maximum and still inside the limits of age (minimum 18, maximum 99) |
| 25 | age | the maximum: 99 | `99` | accepted | 201 | 99 is the maximum and still inside the limits of age (minimum 18, maximum 99) |
| 26 | age | just above the maximum: 100 | `100` | rejected | 422 | 100 is just above the maximum and falls outside the limits of age (minimum 18, maximum 99) |
| 27 | birthday | just below the minimum: 1949-12-31 | `"1949-12-31"` | rejected | 422 | 1949-12-31 is just below the minimum and falls outside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) |
| 28 | birthday | the minimum: 1950-01-01 | `"1950-01-01"` | accepted | 201 | 1950-01-01 is the minimum and still inside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) |
| 29 | birthday | the maximum: 2008-12-31 | `"2008-12-31"` | accepted | 201 | 2008-12-31 is the maximum and still inside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) |
| 30 | birthday | just above the maximum: 2009-01-01 | `"2009-01-01"` | rejected | 422 | 2009-01-01 is just above the maximum and falls outside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) |
| 31 | phone | just below the minimum: 6 digits | `"+123456"` | rejected | 422 | 6 digits is just below the minimum and falls outside the limits of phone (minimum 7 digits, maximum 15 digits) |
| 32 | phone | the minimum: 7 digits | `"+1234567"` | accepted | 201 | 7 digits is the minimum and still inside the limits of phone (minimum 7 digits, maximum 15 digits) |
| 33 | phone | the maximum: 15 digits | `"+123456789012345"` | accepted | 201 | 15 digits is the maximum and still inside the limits of phone (minimum 7 digits, maximum 15 digits) |
| 34 | phone | just above the maximum: 16 digits | `"+1234567890123456"` | rejected | 422 | 16 digits is just above the maximum and falls outside the limits of phone (minimum 7 digits, maximum 15 digits) |

## Invalid (19)

| # | Field | Case | Input | Expected | Status | Reason |
| --- | --- | --- | --- | --- | --- | --- |
| 35 | name | number instead of text | `12345` | rejected | 422 | name must be a string, a JSON number is rejected |
| 36 | email | malformed email: has no @ sign | `"plainaddress"` | rejected | 422 | "plainaddress" has no @ sign |
| 37 | email | malformed email: has no local part | `"@example.com"` | rejected | 422 | "@example.com" has no local part |
| 38 | email | malformed email: has no domain | `"user@"` | rejected | 422 | "user@" has no domain |
| 39 | email | malformed email: has two @ signs | `"user@@example.com"` | rejected | 422 | "user@@example.com" has two @ signs |
| 40 | email | malformed email: contains a space | `"user name@example.com"` | rejected | 422 | "user name@example.com" contains a space |
| 41 | email | duplicate of an existing value | `"user@example.com"` | rejected | 422 | email must be unique and this value is already taken |
| 42 | age | text instead of integer | `"abc"` | rejected | 422 | age must be an integer, "abc" is not numeric |
| 43 | age | fractional number | `12.5` | rejected | 422 | age must be an integer, 12.5 has a fractional part |
| 44 | role | value outside the allowed set | `"not_allowed"` | rejected | 422 | "not_allowed" is not one of: admin, editor, viewer |
| 45 | role | wrong letter case | `"ADMIN"` | rejected | 422 | allowed values are case-sensitive, "ADMIN" does not match "admin" |
| 46 | birthday | bad date: is not a date | `"not-a-date"` | rejected | 422 | "not-a-date" is not a date |
| 47 | birthday | bad date: is a calendar date that does not exist | `"2026-02-30"` | rejected | 422 | "2026-02-30" is a calendar date that does not exist |
| 48 | birthday | bad date: is not in Y-m-d format | `"31/12/2026"` | rejected | 422 | "31/12/2026" is not in Y-m-d format |
| 49 | birthday | bad date: has month 13 | `"2026-13-01"` | rejected | 422 | "2026-13-01" has month 13 |
| 50 | phone | letters in phone number | `"call-me-maybe"` | rejected | 422 | phone accepts digits with an optional leading plus only |
| 51 | phone | double plus prefix | `"++201001234567"` | rejected | 422 | only one leading plus is allowed |
| 52 | newsletter | word instead of boolean | `"maybe"` | rejected | 422 | newsletter must be true or false, "maybe" is neither |
| 53 | newsletter | number outside 0 and 1 | `2` | rejected | 422 | newsletter accepts only 0 and 1 as numbers |

## Missing (21)

| # | Field | Case | Input | Expected | Status | Reason |
| --- | --- | --- | --- | --- | --- | --- |
| 54 | name | field omitted | `(field omitted)` | rejected | 422 | name is required and was not sent |
| 55 | name | explicit null | `null` | rejected | 422 | name is required and null is not a value |
| 56 | name | empty string | `""` | rejected | 422 | name is required and an empty string counts as missing |
| 57 | email | field omitted | `(field omitted)` | rejected | 422 | email is required and was not sent |
| 58 | email | explicit null | `null` | rejected | 422 | email is required and null is not a value |
| 59 | email | empty string | `""` | rejected | 422 | email is required and an empty string counts as missing |
| 60 | age | field omitted | `(field omitted)` | rejected | 422 | age is required and was not sent |
| 61 | age | explicit null | `null` | rejected | 422 | age is required and null is not a value |
| 62 | age | empty string | `""` | rejected | 422 | age is required and an empty string counts as missing |
| 63 | role | field omitted | `(field omitted)` | rejected | 422 | role is required and was not sent |
| 64 | role | explicit null | `null` | rejected | 422 | role is required and null is not a value |
| 65 | role | empty string | `""` | rejected | 422 | role is required and an empty string counts as missing |
| 66 | birthday | optional field omitted | `(field omitted)` | accepted | 201 | birthday is optional, so leaving it out is fine |
| 67 | birthday | optional field null | `null` | accepted | 201 | birthday is optional and nullable |
| 68 | birthday | optional field empty string | `""` | accepted | 201 | birthday is optional and an empty string is treated as not provided |
| 69 | phone | optional field omitted | `(field omitted)` | accepted | 201 | phone is optional, so leaving it out is fine |
| 70 | phone | optional field null | `null` | accepted | 201 | phone is optional and nullable |
| 71 | phone | optional field empty string | `""` | accepted | 201 | phone is optional and an empty string is treated as not provided |
| 72 | newsletter | optional field omitted | `(field omitted)` | accepted | 201 | newsletter is optional, so leaving it out is fine |
| 73 | newsletter | optional field null | `null` | accepted | 201 | newsletter is optional and nullable |
| 74 | newsletter | optional field empty string | `""` | accepted | 201 | newsletter is optional and an empty string is treated as not provided |
