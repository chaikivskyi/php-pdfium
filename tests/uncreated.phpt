--TEST--
PDO::FETCH_CLASS cannot make a class only the extension creates; it throws instead of handing out an object that crashes PHP
--EXTENSIONS--
pdfium
pdo_sqlite
--FILE--
<?php
$pdo = new PDO('sqlite::memory:');
foreach (get_declared_classes() as $class) {
    $constructor = str_starts_with($class, 'Pdfium\\') ? (new ReflectionClass($class))->getConstructor() : null;
    if (!$constructor?->isPrivate()) {
        continue;
    }
    try {
        $pdo->query("SELECT '$class'")->fetchAll(PDO::FETCH_CLASS | PDO::FETCH_CLASSTYPE);
        echo "$class was created\n";
    } catch (Error $e) {
        if ($e->getMessage() !== "$class cannot be created outside the extension") {
            echo $e->getMessage(), "\n";
        }
    }
}
echo "done\n";
?>
--EXPECT--
done
