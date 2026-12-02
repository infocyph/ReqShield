Sanitization and Normalization
==============================

ReqShield sanitizers perform deterministic input normalization and filtering.
Schema pipelines are normalized, resolved, and cached before validation;
wildcard patterns are also prepared before the hot path.

.. code-block:: php

    $validator = Validator::make([
        'email' => [
            'rules' => 'required|email',
            'sanitize' => ['trim', 'lowercase'],
        ],
    ])->setSanitizers([
        'contacts.*.email' => ['trim', 'lowercase'],
    ]);

For direct use:

.. code-block:: php

    use Infocyph\ReqShield\Sanitizer;
    use function Infocyph\ReqShield\sanitize;

    $email = Sanitizer::email($value);
    $slug = Sanitizer::slug($title);
    $normalized = sanitize($value, ['trim', 'lowercase']);

The retained operations cover scalar normalization, case conversion, text
processing, phone/currency/filename/domain formats, alphanumeric filtering,
HTML encoding/decoding, ``stripTags``, SQL-LIKE escaping, base64/JSON, and array
normalization.

Sanitized Structures and Unknown Fields
---------------------------------------

Sanitizers run before rule evaluation. Input limits are checked again after
sanitization, and ``strict()`` / ``stripUnknown()`` inspect fields introduced
by decoding or custom transformations as well as the original input.
Direct field pipelines run before wildcard pipelines. Each wildcard pipeline
observes the current structure, including parent replacements and removals by
prior pipelines. Bounds are enforced before subsequent wildcard traversal;
removed descendants are not reconstructed from a stale flattened snapshot.

.. code-block:: php

    use Infocyph\ReqShield\Validator;

    $validator = Validator::make([
        'user' => 'array',
        'user.name' => 'required|string',
    ])->setSanitizers(['user' => ['jsonDecode']])->stripUnknown();

    $result = $validator->validate([
        'user' => '{"name":"ok","is_admin":true}',
    ]);

    $result->passes();           // true
    $result->safe()['user'];     // ['name' => 'ok']
    $result->typed()['user'];    // ['name' => 'ok']

With ``strict()`` instead, the result fails with an error for
``user.is_admin``; that field is still absent from the validated parent.
Allowing unknown fields explicitly retains the existing permissive policy.

When using ``validateWithRunwire()``, every sanitizer invocation checks
cancellation and deadline expiry before and after execution. A cancelled
sanitizer prevents later pipeline callbacks and rule execution. Standalone
``Sanitizer`` calls have no host execution context; see
:doc:`runwire-integration`.

HTML and Escaping Utilities
---------------------------

``htmlEncode()``, ``htmlDecode()``, and ``stripTags()`` are utilities, not a
security boundary. ReqShield deliberately has no ``removeXss()``,
``removeSqlPatterns()``, or ``stripUnsafeTags()`` APIs because those names imply
guarantees a generic filter cannot provide.

Use prepared, parameterized queries for SQL security. Use contextual escaping
at the output sink for HTML, JavaScript, URL, and attribute contexts. Use a
dedicated HTML purifier when rich user-authored HTML is allowed. Authorization
and CSRF protection belong to the application or HTTP framework layer.

``escapeLike()`` escapes wildcard characters for a LIKE value; it does not make
an SQL statement safe. Bind its result as a query parameter.


Slug Portability
----------------

``slug()`` uses transliteration-capable iconv implementations when available,
then falls back to the optional Intl transliterator. Unsupported iconv builds
(such as musl's) are not called with ``//TRANSLIT``. Without either capability,
non-ASCII characters are handled by the normal slug separator filter.
For libiconv, accent punctuation generated while transliterating letters is
removed without deleting punctuation supplied by the caller. With a supported
transliterator, ``Café déjà vu`` becomes ``cafe-deja-vu`` and
``Café's naïve résumé`` becomes ``cafe-s-naive-resume``.
