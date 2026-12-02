Upgrading to ReqShield 3.4
==========================

ReqShield 3.4.0 is the production-remediation release following 3.3.1.
The public validation entry points, result helpers, built-in rule classes
and PHP 8.4 minimum remain available. This minor release intentionally
includes limited subclass and input-behavior compatibility changes. Review
the following before upgrading, especially if you extend built-in classes
or validate externally supplied nested payloads.

Installation and Dependencies
-----------------------------

After 3.4.0 is published, update the application constraint:

.. code-block:: bash

    composer require 'infocyph/reqshield:^3.4'

PHP 8.4+ remains required; hosted verification covers PHP 8.4, 8.5 and 8.6.
The manifest now explicitly requires ext-ctype, in addition to ext-fileinfo,
ext-filter, ext-hash and ext-mbstring. Schema-cache hashing requires xxh3;
large input-shape signatures use SHA-256. See :doc:`installation`.

DBLayer and Runwire remain optional. The development/reference constraints
are DBLayer ^6.2 and Runwire ^4.0.1. The existing native DBLayer API floor
is 6.0; versions below 6.0 conflict with ReqShield. DBLayer owns its
ArrayKit and CacheLayer requirements. For an application using both
optional integrations, update its own constraints:

.. code-block:: bash

    composer require 'infocyph/dblayer:^6.2' 'infocyph/runwire:^4.0.1'

Use only the packages needed by your application. Forward the actual
host-owned Runwire contexts to the existing validateWithRunwire() method.
The ordinary validate() path does not require a host runtime. See
:doc:`database-rules` and :doc:`runwire-integration`.

Subclass Compatibility
----------------------

Four previously untyped protected cache constants now have native int
types. If you override any of them, your declaration must also use int:

* Validator::MAX_COMPILED_SCHEMA_CACHE
* Validator::MAX_PROCESS_PLAN_CACHE
* Validator::MAX_WILDCARD_SCHEMA_CACHE
* ActiveUrl::MAX_DNS_CACHE_ENTRIES

For example, a previous declaration of
``protected const MAX_COMPILED_SCHEMA_CACHE = 128;`` must become:

.. code-block:: php

    use Infocyph\ReqShield\Validator;

    class ApplicationValidator extends Validator
    {
        protected const int MAX_COMPILED_SCHEMA_CACHE = 128;
    }

The other constants follow the same rule. SchemaCompiler's
MAX_RESOLVED_RULE_CACHE already had a native type in 3.3.1 and requires
no additional migration. Applications that do not override these constants
need no subclass change. See :doc:`custom-rules`.

Nested Results and Casts
------------------------

Leaf-only schemas continue to return concrete dotted result keys; they do
not implicitly create a validated parent array. If a consumer needs a
nested parent in its output, explicitly validate that parent as well:

.. code-block:: php

    use Infocyph\ReqShield\Validator;

    $validator = Validator::make([
        'items' => 'required|array',
        'items.*.quantity' => 'required|integer',
    ])->setCasts([
        'items.*.quantity' => 'integer',
    ])->stripUnknown();

    $result = $validator->validate([
        'items' => [['quantity' => '2', 'internal' => true]],
    ]);

    if ($result->passes()) {
        $result->typed()['items'];             // [['quantity' => 2]]
        $result->typed()['items.0.quantity'];  // 2
        $result->validated()['items'];         // [['quantity' => '2']]
    }

Without the items parent rule, the typed result contains only
items.0.quantity. Direct casts run before wildcard casts. Explicitly
validated parent arrays now reflect cast descendant values in typed output
without changing the uncast validated()/safe() result. Unknown, invalid,
excluded and callback-rejected descendants cannot survive in separately
validated ancestor arrays merely because an ancestor passed.

Do not rely on unvalidated children leaking through a parent. Keep the
raw input separate when it is genuinely needed. See :doc:`handling-results`
and :doc:`nested-validation`.

Sanitizers, Paths and Resource Limits
-------------------------------------

Direct field pipelines run first. Each subsequent wildcard sanitizer
sees the current structure, including replacements and removals made by
earlier pipelines; removed descendants are not recreated. Resource bounds
are checked before further wildcard traversal and after sanitization.

Root dotted input now expands wildcard rules even when no sanitizer is
configured. Conflicting scalar ancestors and dotted descendants throw
InvalidArgumentException. Empty wildcard member keys and those containing
dots, commas, pipes or asterisks are rejected; use delimiter-free IDs.

Dotted paths count toward logical maxDepth. The maxWildcardExpansions
budget counts generated targets per wildcard pattern, including overlapping
patterns; explicit non-wildcard rules do not consume it. A changed budget
cannot reuse a wildcard plan generated under a different limit. Review
custom limits against real workloads rather than disabling limits.

When a concrete validation path overlaps a wildcard, the concrete rules
apply regardless of declaration order. Check schemas that previously placed
a wildcard after a concrete path to override it.

Input limits throw Infocyph\ReqShield\Exceptions\InputLimitException,
not ValidationException. Catch it separately at your transport boundary.
See :doc:`sanitization` and :doc:`nested-validation`.

Rule Behavior Corrections
-------------------------

* size compares numeric magnitude, so 2.0 and 2 are equivalent.
  Existing numeric strings, character lengths, array counts and upload
  kilobyte measurements retain their historical meaning. A numeric size
  key in an array is interpreted as upload metadata; use an explicit
  count callback when collection cardinality is intended.
* digits_between accepts ASCII digits only, like the other digit rules.
  Signed, decimal, scientific-notation and whitespace-padded values fail.
* alpha, alpha_num, alpha_dash, hex_color and ulid reject trailing
  newlines rather than accepting a partial end-of-string match.
* gt, gte, lt and lte require numeric values on both sides. For dates use
  before/after or their inclusive variants.
* date_format rejects NUL-containing input as a validation failure.
* Enum rules, schema casts and typed accessors agree on case instances, case
  names and backing values of the declared type. Invalid input fails enum
  validation, throws CastException from a schema cast, or returns the typed
  accessor's default.
* Pipe-separated regex and not_regex expressions follow native PHP
  delimiter rules, including nested paired delimiters and escaped
  characters. Unicode letters and combining marks are distinct
  categories; use an explicit mark-aware PCRE when required.
* JSON Schema/OpenAPI exports remove native regex delimiters and modifiers;
  PCRE and JSON Schema regex dialects are not interchangeable. Exports are
  descriptive and do not replace server-side validation.

See :doc:`rule-reference` and :doc:`advanced-features`.

Application Upgrade Checklist
-----------------------------

* Check subclass constant overrides and installed PHP extensions.
* Retest both mutable and compiled validation with nested/wildcard payloads,
  strict/strip policies, parent casts and sanitizer pipelines.
* Update assertions that expected implicit nested results or caught the
  wrong exception type; preserve independent expected values and rejection
  checks.
* Recheck custom rule callbacks, database constraints, tenant isolation,
  cancellation and host lifecycle behavior where applicable.
* Rebuild frozen registries and compiled snapshots on deployment; do not
  reuse execution contexts from an older worker.
* Validate the actual published dependency chain in the application. The
  upstream candidate checks in :doc:`benchmark` are not certification of a
  downstream application's workload.
