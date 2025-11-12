#!/bin/bash

echo "Finding PHP files in src directory..."

find tests -name "*.php" -type f | while read file; do
	if grep -q "declare(strict_types=1)" "$file"; then
		echo "strict_types found in: $file"
	else
		echo "missing strict_types in $file"
		sed -i "s/<?php/<?php\n\ndeclare(strict_types=1);/" "$file"
	fi
done
