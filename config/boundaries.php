<?php

declare(strict_types=1);

/*
 * The oxid-nova packages that each package type may require (architecture: Appendix A.6 rules 1 to 3,
 * sections 7.2 and 9.4). The key is a pattern for the package name without the vendor prefix; the first
 * pattern that matches is used. "require-dev" is permitted in addition to "require".
 */
return [
    'quality' => ['require' => [], 'require-dev' => []],
    'platform-contracts' => ['require' => [], 'require-dev' => ['quality']],
    'kernel-contracts' => ['require' => [], 'require-dev' => ['quality']],
    'kernel' => ['require' => ['kernel-contracts', 'platform-contracts'], 'require-dev' => ['quality']],
    // The interfaces and data objects that a domain module gives to other domain modules: no code of a tier.
    'domain-*-contracts' => ['require' => [], 'require-dev' => ['quality']],
    'domain-*' => ['require' => ['kernel-contracts', 'domain-*-contracts'], 'require-dev' => ['quality']],
    // The container tests of the runtime image check each response against the public contracts.
    'platform' => ['require' => ['kernel', 'domain-*'], 'require-dev' => ['platform-contracts', 'quality']],
    'merchant-sdk' => ['require' => ['platform-contracts'], 'require-dev' => ['quality']],
    'merchant-sdk-testkit' => ['require' => ['merchant-sdk', 'platform-contracts'], 'require-dev' => ['quality']],
    'plugin-*' => ['require' => ['merchant-sdk'], 'require-dev' => ['merchant-sdk-testkit', 'quality']],
    // A merchant application (tier 3): the SDK and merchant modules, never a platform package.
    'merchant-server' => [
        'require' => ['merchant-sdk', 'plugin-*'],
        'require-dev' => ['merchant-sdk-testkit', 'quality'],
    ],
];
