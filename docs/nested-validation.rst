Nested and Wildcard Validation
==============================

Dot paths and wildcards are detected automatically. No enable call is required,
and optimized targeted traversal is the default.

.. code-block:: php

    $validator = Validator::make([
        'user.email' => 'required|email',
        'groups.*.members.*.email' => 'required|email',
    ]);

    $result = $validator->validate($data);

Errors use concrete indexed paths such as
``groups.0.members.2.email``. Multiple wildcards, wildcard aliases, custom
messages, sanitizers, casts, and database rules share the same expansion engine.

For validation rules, a concrete path such as ``items.0.id`` takes precedence
over a matching wildcard rule such as ``items.*.id`` in either declaration
order. Other items still use the wildcard. When multiple wildcard patterns
match a field without a concrete rule, the last declared pattern supplies its
rules. Every generated target still counts toward the wildcard expansion limit.

Associative member keys are supported, for example ``items.alice.value``.
Empty wildcard member keys and keys containing ``.``, ``,``, ``|`` or
``*`` throw ``InvalidArgumentException`` before rule execution. These delimiters cannot
be represented safely in a captured dependency expression such as
``required_if:items.*.enabled,1``. Use delimiter-free identifiers or numeric
array indexes. The restriction applies to mutable and compiled validators.
Root-level dotted
payloads such as ``items.2.id`` are normalized before wildcard expansion, even
without sanitizers. Literal nested member keys are not reinterpreted as paths.
Scalar/array ancestor conflicts are rejected before validation or sanitization.

Traversal Modes
---------------

``targeted`` is the default and extracts only validation targets and their
compiled dependency paths. The old ``required`` value is accepted as an alias.
Use ``setNestedFlattenMode('all')`` only when every flattened input path is
needed. ``enableNestedValidation()`` remains as a traversal-mode convenience;
it is not needed to activate nested behavior.

Resource Limits
---------------

Nested traversal and wildcard expansion are bounded. Generous defaults protect
long-running workers from pathological input amplification. Override them for a
known workload:

.. code-block:: php

    $validator->limits(
        maxDepth: 32,
        maxFields: 10_000,
        maxWildcardExpansions: 10_000,
        maxFlattenedPaths: 10_000,
    );

Crossing a limit throws ``InputLimitException``. Dotted input paths count
against logical depth just like nested arrays. The wildcard budget counts each
concrete generated target per wildcard pattern, including overlapping patterns,
but excludes explicit non-wildcard rules. Changing a validator's limit cannot
reuse a plan generated under a different budget. Compiled and wildcard-plan
caches are bounded and scoped so closure or mutable-object schemas are not put
in the process-wide pure-schema cache.
