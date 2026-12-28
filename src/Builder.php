<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

use JDZ\Pdf\Helper;
use JDZ\Pdf\Contract\BuilderInterface;
use JDZ\Utils\Data as jData;
use Symfony\Component\Yaml\Yaml;

/**
 * Base of a PDF builder: holds the sources and target paths, the document data and a
 * Helper, and loads the modelizer config files (<sourcesPath>config/modelizer.<name>.yml)
 * with their inheritance.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Builder implements BuilderInterface
{
    protected string $sourcesPath;
    protected string $targetPath;
    protected jData $data;
    protected Helper $helper;
    protected bool $toc = false;

    /** the config files being loaded, outermost first, to catch an inheritance loop */
    private array $loadingConfigFiles = [];

    /**
     * @param string $sourcesPath the sources folder, ending with a slash (config/ is appended as is)
     * @param string $targetPath  the file build() writes the PDF to
     */
    public function __construct(string $sourcesPath, string $targetPath, jData $data)
    {
        $this->sourcesPath = $sourcesPath;
        $this->targetPath = $targetPath;
        $this->data = $data;
        $this->helper = new Helper();
    }

    /**
     * The sources folder, ending with a slash.
     */
    public function getSourcesPath(): string
    {
        return $this->sourcesPath;
    }

    /**
     * @param string $sourcesPath ending with a slash: config file paths are appended to it as is
     */
    public function setSourcesPath(string $sourcesPath): static
    {
        $this->sourcesPath = $sourcesPath;
        return $this;
    }

    /**
     * The file build() writes the PDF to.
     */
    public function getTargetPath(): string
    {
        return $this->targetPath;
    }

    /**
     * Sets the file build() writes the PDF to.
     */
    public function setTargetPath(string $targetPath): static
    {
        $this->targetPath = $targetPath;
        return $this;
    }

    /**
     * The document data given to the builder.
     */
    public function getData(): jData
    {
        return $this->data;
    }

    /**
     * Replaces the document data.
     */
    public function setData(jData $data): static
    {
        $this->data = $data;
        return $this;
    }

    /**
     * The helper created with the builder.
     */
    public function getHelper(): Helper
    {
        return $this->helper;
    }

    /**
     * Whether a table of contents is wanted (false by default).
     */
    public function getToc(): bool
    {
        return $this->toc;
    }

    /**
     * Asks for a table of contents or not. The flag is only stored: build() acts on it.
     */
    public function withToc(bool $toc): static
    {
        $this->toc = $toc;
        return $this;
    }

    /**
     * The config of a modelizer merged with the files it inherits from. Inherited files
     * are applied first, ancestors before descendants, and the modelizer's own values
     * last; the colors and fonts maps are merged key by key and are always in the result.
     * An unknown modelizer (no config file) loads the base config.
     *
     * @param string $modelizer the config name, e.g. "form" for config/modelizer.form.yml
     * @return array<string, mixed>
     * @throws \Exception on a circular inheritance
     * @throws \Symfony\Component\Yaml\Exception\ParseException on invalid YAML
     */
    protected function loadModelizerConfig(string $modelizer): array
    {
        $data = new jData();

        $colors   = [];
        $fonts    = [];
        $inherits = [];

        // an unknown modelizer is the base one (it used to be an empty config: no colours, no fonts)
        if (!file_exists($this->modelizerConfigPath($modelizer))) {
            $modelizer = 'base';
        }

        $config = $this->loadModelizerConfigFile($modelizer, $inherits);

        foreach ($inherits as $inherit) {
            $tmp = $this->loadModelizerConfigFile($inherit);

            if (isset($tmp['colors'])) {
                $colors = array_merge($colors, $tmp['colors']);
                unset($tmp['colors']);
            }

            if (isset($tmp['fonts'])) {
                $fonts = array_merge($fonts, $tmp['fonts']);
                unset($tmp['fonts']);
            }

            $data->sets($tmp);
        }

        if (isset($config['colors'])) {
            $colors = array_merge($colors, $config['colors']);
            unset($config['colors']);
        }

        if (isset($config['fonts'])) {
            $fonts = array_merge($fonts, $config['fonts']);
            unset($config['fonts']);
        }

        $config['colors'] = $colors;
        $config['fonts'] = $fonts;

        $data->sets($config);

        return $data->all();
    }

    /**
     * The path of a modelizer config file: <sourcesPath>config/modelizer.<file>.yml.
     */
    protected function modelizerConfigPath(string $file): string
    {
        return $this->sourcesPath . 'config/modelizer.' . $file . '.yml';
    }

    /**
     * Parses one modelizer config file (YAML, !php/const allowed) and resolves its
     * inherits list recursively; the inherits key is removed from the result. A missing
     * or empty file, or one that is not a map, gives [].
     *
     * @param array $inherits receives the names of the inherited files, deepest ancestors
     *                        first, each name once
     * @return array<string, mixed>
     * @throws \Exception when a file inherits from a file being loaded up the chain
     * @throws \Symfony\Component\Yaml\Exception\ParseException on invalid YAML
     */
    protected function loadModelizerConfigFile(string $file, array &$inherits = []): array
    {
        $path = $this->modelizerConfigPath($file);

        $data = [];

        if (file_exists($path)) {
            // an empty or comment-only file parses to null
            $data = Yaml::parseFile($path, Yaml::PARSE_CONSTANT);
            if (!is_array($data)) {
                $data = [];
            }

            if (!empty($data['inherits'])) {
                // a file already being loaded up the chain is a loop (it recursed forever)
                if (in_array($file, $this->loadingConfigFiles, true)) {
                    throw new \Exception('Circular modelizer inheritance: ' . implode(' > ', [...$this->loadingConfigFiles, $file]));
                }

                $this->loadingConfigFiles[] = $file;

                try {
                    foreach ($data['inherits'] as $inherit) {
                        if (!in_array($inherit, $inherits)) {
                            $this->loadModelizerConfigFile($inherit, $inherits);
                            if (!in_array($inherit, $inherits)) {
                                $inherits[] = $inherit;
                            }
                        }
                    }
                } finally {
                    array_pop($this->loadingConfigFiles);
                }

                unset($data['inherits']);
            }
        }

        return $data;
    }
}
