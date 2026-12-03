<?php


$vendorDir = dirname(dirname(__FILE__));
$baseDir = dirname($vendorDir);

return array(
    'BPML\\Request\\Ajax' => $baseDir . '/includes/Request/Ajax.php',
    'BPML_Compatibility' => $baseDir . '/includes/class-bpml-compatibility.php',
    'BPML_Filters' => $baseDir . '/includes/class.filters.php',
    'BPML_XProfile' => $baseDir . '/includes/class.xprofile.php',
    'Composer\\InstalledVersions' => $vendorDir . '/composer/InstalledVersions.php',
    'WPML\\BuddyPress\\Activities' => $baseDir . '/includes/class.activities.php',
    'WPML\\BuddyPress\\ActivityTopics' => $baseDir . '/includes/class.activityTopics.php',
    'WPML\\BuddyPress\\Addons\\BPXprofileCustomFieldTypes' => $baseDir . '/includes/addons/BPXprofileCustomFieldTypes.php',
    'WPML\\BuddyPress\\Albums' => $baseDir . '/includes/class.albums.php',
    'WPML\\BuddyPress\\DirectoryPostTypeNotice' => $baseDir . '/includes/class.directoryPostTypeNotice.php',
    'WPML\\BuddyPress\\Documents' => $baseDir . '/includes/class.documents.php',
    'WPML\\BuddyPress\\Emails' => $baseDir . '/includes/class.emails.php',
    'WPML\\BuddyPress\\ForumActivities' => $baseDir . '/includes/class.forumActivities.php',
    'WPML\\BuddyPress\\ForumCounts' => $baseDir . '/includes/class.forumCounts.php',
    'WPML\\BuddyPress\\GroupTypes' => $baseDir . '/includes/class.groupTypes.php',
    'WPML\\BuddyPress\\Groups' => $baseDir . '/includes/class.groups.php',
    'WPML\\BuddyPress\\Members' => $baseDir . '/includes/class.members.php',
    'WPML\\BuddyPress\\ProfileTypes' => $baseDir . '/includes/class.profileTypes.php',
    'WPML\\BuddyPress\\Sanitizer' => $baseDir . '/includes/class.sanitizer.php',
    'WPML\\BuddyPress\\StringSourceLanguage' => $baseDir . '/includes/class.string-source-language.php',
    'WPML\\BuddyPress\\StringTranslationPolicy' => $baseDir . '/includes/class.string-translation-policy.php',
    'WPML\\BuddyPress\\StringTranslationWrite' => $baseDir . '/includes/class.string-translation-write.php',
    'WPML\\BuddyPress\\Upgrade' => $baseDir . '/includes/class.upgrade.php',
    'WPML_Core_Version_Check' => $vendorDir . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-core-version-check.php',
    'WPML_Dependencies' => $vendorDir . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-dependencies.php',
    'WPML_Dependencies_Default_Texts' => $vendorDir . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-dependencies-default-texts.php',
    'WPML_Dependencies_Texts' => $vendorDir . '/wpml-shared/wpml-lib-dependencies/src/dependencies/interface-wpml-dependencies-texts.php',
    'WPML_PHP_Version_Check' => $vendorDir . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-php-version-check.php',
);
