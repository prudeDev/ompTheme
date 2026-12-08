<?php

/**
 * @file plugins/themes/publicTheme/classes/PublicThemeJats.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemeJats
 * @ingroup plugins_themes_publicTheme
 *
 * @brief Turns a JATS (or BITS) XML file into readable HTML: title, abstract,
 *        sections, lists, figures, tables and references.
 *
 *        Safe by construction: the HTML is built element by element with
 *        DOM, only from a fixed list of tags, and the only attributes copied
 *        are ids, table spans and http(s) or #fragment links. Nothing from the
 *        file is ever output as raw markup.
 */

class PublicThemeJats {

	/** Inline JATS tags and the HTML tag they become. */
	const INLINE = array(
		'bold' => 'strong', 'italic' => 'em', 'sup' => 'sup', 'sub' => 'sub', 'monospace' => 'code',
		'underline' => 'u', 'sc' => 'span', 'named-content' => 'span', 'styled-content' => 'span',
		'inline-formula' => 'span', 'tex-math' => 'code',
	);

	/** Table tags copied as they are. */
	const TABLE = array('table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col');

	/** Elements whose content is not shown in the body. */
	const SKIP = array('front', 'back', 'label', 'title', 'caption', 'object-id', 'alt-text', 'processing-meta');

	/** @var DOMDocument the HTML being built */
	protected $html;

	/**
	 * @param string $xml
	 * @return array|null {title, html} or null when it is not JATS
	 */
	public function render($xml) {
		$source = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		// LIBXML_NONET and no LIBXML_NOENT: no network access, no external entities
		$ok = $source->loadXML($xml, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		if (!$ok || !$source->documentElement || !in_array($source->documentElement->localName, array('article', 'book', 'book-part'), true)) {
			return null;
		}
		$root = $source->documentElement;

		$this->html = new DOMDocument('1.0', 'UTF-8');
		$container = $this->html->createElement('div');
		$container->setAttribute('class', 'jats');
		$this->html->appendChild($container);

		$title = $this->firstText($root, array('article-title', 'book-title', 'title'));

		$abstract = $this->first($root, 'abstract');
		if ($abstract) {
			$section = $this->el($container, 'section', array('class' => 'jats_abstract'));
			$this->el($section, 'h2', array(), $this->firstText($abstract, array('title')) ?: 'Abstract');
			$this->children($abstract, $section, 3);
		}

		$body = $this->first($root, 'body');
		if (!$body) {
			$body = $this->first($root, 'book-body');
		}
		if ($body) {
			$main = $this->el($container, 'div', array('class' => 'jats_body'));
			$this->children($body, $main, 2);
		}

		$refList = $this->first($root, 'ref-list');
		if ($refList) {
			$section = $this->el($container, 'section', array('class' => 'jats_references'));
			$this->el($section, 'h2', array(), $this->firstText($refList, array('title')) ?: 'References');
			$list = $this->el($section, 'ol');
			foreach ($refList->getElementsByTagName('ref') as $ref) {
				$item = $this->el($list, 'li', $this->idAttr($ref));
				$citation = $this->first($ref, 'mixed-citation') ?: $this->first($ref, 'element-citation') ?: $ref;
				$this->inline($citation, $item);
				$doi = null;
				foreach ($ref->getElementsByTagName('pub-id') as $pubId) {
					if ($pubId->getAttribute('pub-id-type') === 'doi') $doi = trim($pubId->textContent);
				}
				if ($doi && preg_match('#^10\.\d{4,9}/\S+$#', $doi)) {
					$item->appendChild($this->html->createTextNode(' '));
					$this->el($item, 'a', array('href' => 'https://doi.org/' . $doi), 'https://doi.org/' . $doi);
				}
			}
		}

		return array('title' => $title, 'html' => $this->html->saveHTML($container));
	}

	/**
	 * Block content of a node.
	 */
	protected function children($node, $parent, $level) {
		foreach ($node->childNodes as $child) {
			if ($child->nodeType === XML_TEXT_NODE) {
				if (trim($child->textContent) !== '') $parent->appendChild($this->html->createTextNode($child->textContent));
				continue;
			}
			if ($child->nodeType !== XML_ELEMENT_NODE) continue;
			$name = $child->localName;
			if (in_array($name, self::SKIP, true)) continue;

			switch ($name) {
				case 'sec':
				case 'book-part':
				case 'chapter':
				case 'app':
					$section = $this->el($parent, 'section', $this->idAttr($child));
					$heading = $this->firstText($child, array('title'), true);
					if ($heading !== '') {
						$label = $this->firstText($child, array('label'), true);
						$this->el($section, 'h' . min(6, $level), array(), trim($label . ' ' . $heading));
					}
					$this->children($child, $section, $level + 1);
					break;
				case 'p':
					$this->inline($child, $this->el($parent, 'p', $this->idAttr($child)));
					break;
				case 'list':
					$type = $child->getAttribute('list-type');
					$list = $this->el($parent, in_array($type, array('order', 'alpha-lower', 'alpha-upper', 'roman-lower', 'roman-upper'), true) ? 'ol' : 'ul');
					foreach ($child->childNodes as $item) {
						if ($item->nodeType === XML_ELEMENT_NODE && $item->localName === 'list-item') {
							$this->children($item, $this->el($list, 'li'), $level);
						}
					}
					break;
				case 'disp-quote':
					$this->children($child, $this->el($parent, 'blockquote'), $level);
					break;
				case 'fig':
				case 'table-wrap':
				case 'boxed-text':
					$figure = $this->el($parent, 'figure', $this->idAttr($child) + array('class' => 'jats_' . $name));
					$caption = $this->first($child, 'caption');
					$label = $this->firstText($child, array('label'), true);
					if ($caption || $label !== '') {
						$figcaption = $this->el($figure, 'figcaption');
						if ($label !== '') $this->el($figcaption, 'strong', array(), $label . ' ');
						if ($caption) $this->inline($caption, $figcaption);
					}
					foreach ($child->getElementsByTagName('graphic') as $graphic) {
						$href = $graphic->getAttributeNS('http://www.w3.org/1999/xlink', 'href');
						if (preg_match('#^https?://#i', $href)) {
							$this->el($figure, 'img', array('src' => $href, 'alt' => $label ?: 'Figure', 'loading' => 'lazy'));
						}
					}
					foreach ($child->getElementsByTagName('table') as $table) {
						$this->table($table, $this->el($figure, 'div', array('class' => 'jats_table')));
					}
					if ($name === 'boxed-text') $this->children($child, $figure, $level + 1);
					break;
				case 'disp-formula':
				case 'preformat':
				case 'code':
					$this->el($parent, 'pre', array(), $child->textContent);
					break;
				case 'table':
					$this->table($child, $parent);
					break;
				default:
					$this->children($child, $parent, $level);
			}
		}
	}

	/**
	 * Inline content: text with emphasis, links and cross references.
	 */
	protected function inline($node, $parent) {
		foreach ($node->childNodes as $child) {
			if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
				$parent->appendChild($this->html->createTextNode($child->textContent));
				continue;
			}
			if ($child->nodeType !== XML_ELEMENT_NODE) continue;
			$name = $child->localName;
			if (isset(self::INLINE[$name])) {
				$this->inline($child, $this->el($parent, self::INLINE[$name]));
			} elseif ($name === 'ext-link' || $name === 'uri') {
				$href = $child->getAttributeNS('http://www.w3.org/1999/xlink', 'href') ?: trim($child->textContent);
				if (preg_match('#^https?://#i', $href)) {
					$this->inline($child, $this->el($parent, 'a', array('href' => $href, 'rel' => 'noopener')));
				} else {
					$this->inline($child, $parent);
				}
			} elseif ($name === 'xref') {
				$rid = preg_replace('/[^A-Za-z0-9_.:-]/', '', strtok($child->getAttribute('rid'), ' '));
				$this->inline($child, $rid !== '' ? $this->el($parent, 'a', array('href' => '#' . $rid)) : $parent);
			} elseif ($name === 'break') {
				$this->el($parent, 'br');
			} elseif ($name === 'fn' || $name === 'label') {
				continue;
			} else {
				$this->inline($child, $parent);
			}
		}
	}

	/**
	 * Copy an XHTML table, keeping only table tags and their spans.
	 */
	protected function table($source, $parent) {
		$name = $source->localName;
		if (!in_array($name, self::TABLE, true)) {
			$this->inline($source, $parent);
			return;
		}
		$attrs = array();
		foreach (array('colspan', 'rowspan', 'scope') as $attr) {
			$value = $source->getAttribute($attr);
			if ($value !== '' && preg_match('/^[a-z0-9]+$/i', $value)) $attrs[$attr] = $value;
		}
		$el = $this->el($parent, $name, $attrs);
		foreach ($source->childNodes as $child) {
			if ($child->nodeType === XML_ELEMENT_NODE) {
				if (in_array($child->localName, self::TABLE, true)) {
					$this->table($child, $el);
				} else {
					$this->inline($child, $el);
				}
			} elseif ($child->nodeType === XML_TEXT_NODE && trim($child->textContent) !== '') {
				$el->appendChild($this->html->createTextNode($child->textContent));
			}
		}
	}

	protected function el($parent, $tag, $attrs = array(), $text = null) {
		$el = $this->html->createElement($tag);
		foreach ($attrs as $k => $v) $el->setAttribute($k, $v);
		if ($text !== null) $el->appendChild($this->html->createTextNode($text));
		$parent->appendChild($el);
		return $el;
	}

	protected function idAttr($node) {
		$id = preg_replace('/[^A-Za-z0-9_.:-]/', '', $node->getAttribute('id'));
		return $id !== '' ? array('id' => $id) : array();
	}

	/**
	 * First descendant with that local name.
	 */
	protected function first($node, $name) {
		$list = $node->getElementsByTagName($name);
		return $list->length ? $list->item(0) : null;
	}

	/**
	 * Text of the first element with one of those names; $direct limits the
	 * search to the node's own children.
	 */
	protected function firstText($node, $names, $direct = false) {
		foreach ($names as $name) {
			if ($direct) {
				foreach ($node->childNodes as $child) {
					if ($child->nodeType === XML_ELEMENT_NODE && $child->localName === $name) {
						return trim(preg_replace('/\s+/', ' ', $child->textContent));
					}
				}
				continue;
			}
			$el = $this->first($node, $name);
			if ($el) return trim(preg_replace('/\s+/', ' ', $el->textContent));
		}
		return '';
	}
}
