import { __ } from "@wordpress/i18n";

import { InspectorControls, useBlockProps } from "@wordpress/block-editor";

import {
  PanelBody,
  TextControl,
  TextareaControl,
  SelectControl,
  ToggleControl,
  RangeControl,
  ColorPalette,
  Notice,
  Spinner,
} from "@wordpress/components";

import { useSelect } from "@wordpress/data";

import ServerSideRender from "@wordpress/server-side-render";

import metadata from "./block.json";

/**
 * Gutenberg editor component.
 *
 * @param {Object} props Block properties.
 */
export default function Edit({ attributes, setAttributes }) {
  const {
    title,
    description,
    category,
    perPage,
    showSearch,
    showCategories,
    showFeatured,
    featuredOnly,
    groupByCategory,
    singleOpen,
    orderby,
    order,
    accentColor,
    titleFontSize,
  } = attributes;

  /**
   * Retrieve FAQ categories from WordPress REST API.
   */
  const categories = useSelect((select) => {
    return select("core").getEntityRecords(
      "taxonomy",

      "sfkb_category",

      {
        per_page: 100,
        hide_empty: false,
        orderby: "name",
        order: "asc",
      },
    );
  }, []);

  /**
   * Prepare category dropdown options.
   */
  const categoryOptions = [
    {
      label: __("All Categories", "smart-faq-knowledge-base"),
      value: "",
    },

    ...(categories || []).map((item) => ({
      label: item.name,

      value: item.slug,
    })),
  ];

  /**
   * Block wrapper properties.
   */
  const blockProps = useBlockProps({
    className: "sfkb-editor-block",
  });

  return (
    <>
      {/* =====================================
                SIDEBAR SETTINGS
            ====================================== */}

      <InspectorControls>
        {/* Content settings */}
        <PanelBody
          title={__("FAQ Content Settings", "smart-faq-knowledge-base")}

          initialOpen={true}
        >
          <TextControl
            label={__("Block Heading", "smart-faq-knowledge-base")}

            value={title}

            onChange={(value) => {
              setAttributes({
                title: value,
              });
            }}
          />

          <TextareaControl
            label={__("Description", "smart-faq-knowledge-base")}

            value={description}

            onChange={(value) => {
              setAttributes({
                description: value,
              });
            }}
          />

          <SelectControl
            label={__("FAQ Category", "smart-faq-knowledge-base")}

            value={category}

            options={categoryOptions}

            onChange={(value) => {
              setAttributes({
                category: value,
              });
            }}

            help={__(
              "Choose a category or display FAQs from all categories.",
              "smart-faq-knowledge-base",
            )}
          />

          {!categories && (
            <Notice status="info" isDismissible={false}>
              {__("Loading FAQ categories...", "smart-faq-knowledge-base")}
            </Notice>
          )}

          <RangeControl
            label={__("FAQs Per Page", "smart-faq-knowledge-base")}

            value={perPage}

            onChange={(value) => {
              setAttributes({
                perPage: value,
              });
            }}

            min={1}

            max={50}
          />
        </PanelBody>

        {/* Display settings */}
        <PanelBody
          title={__("Display Settings", "smart-faq-knowledge-base")}

          initialOpen={true}
        >
          <ToggleControl
            label={__("Enable FAQ Search", "smart-faq-knowledge-base")}

            checked={showSearch}

            onChange={(value) => {
              setAttributes({
                showSearch: value,
              });
            }}
          />

          <ToggleControl
            label={__("Show Category Filters", "smart-faq-knowledge-base")}

            checked={showCategories}

            onChange={(value) => {
              setAttributes({
                showCategories: value,
              });
            }}
          />

          <ToggleControl
            label={__("Show Featured FAQs", "smart-faq-knowledge-base")}

            checked={showFeatured}

            disabled={featuredOnly}

            onChange={(value) => {
              setAttributes({
                showFeatured: value,
              });
            }}
          />

          <ToggleControl
            label={__("Display Only Featured FAQs", "smart-faq-knowledge-base")}

            checked={featuredOnly}

            onChange={(value) => {
              setAttributes({
                featuredOnly: value,

                showFeatured: value ? false : showFeatured,
              });
            }}
          />

          <ToggleControl
            label={__("Group FAQs by Category", "smart-faq-knowledge-base")}

            checked={groupByCategory}

            onChange={(value) => {
              setAttributes({
                groupByCategory: value,
              });
            }}
          />

          <ToggleControl
            label={__("Allow Only One Open Answer", "smart-faq-knowledge-base")}

            checked={singleOpen}

            onChange={(value) => {
              setAttributes({
                singleOpen: value,
              });
            }}
          />
        </PanelBody>

        {/* Sorting */}
        <PanelBody
          title={__("Sorting Settings", "smart-faq-knowledge-base")}

          initialOpen={false}
        >
          <SelectControl
            label={__("Order FAQs By", "smart-faq-knowledge-base")}

            value={orderby}

            options={[
              {
                label: __("Display Priority", "smart-faq-knowledge-base"),
                value: "priority",
              },

              {
                label: __("Publication Date", "smart-faq-knowledge-base"),
                value: "date",
              },

              {
                label: __("Question Title", "smart-faq-knowledge-base"),
                value: "title",
              },

              {
                label: __("Manual Order", "smart-faq-knowledge-base"),
                value: "menu_order",
              },
            ]}

            onChange={(value) => {
              setAttributes({
                orderby: value,
              });
            }}
          />

          <SelectControl
            label={__("Sort Direction", "smart-faq-knowledge-base")}

            value={order}

            options={[
              {
                label: __("Ascending", "smart-faq-knowledge-base"),
                value: "ASC",
              },

              {
                label: __("Descending", "smart-faq-knowledge-base"),
                value: "DESC",
              },
            ]}

            onChange={(value) => {
              setAttributes({
                order: value,
              });
            }}
          />
        </PanelBody>

        {/* Appearance */}
        <PanelBody
          title={__("Appearance Settings", "smart-faq-knowledge-base")}

          initialOpen={false}
        >
          <p className="sfkb-editor-control-label">
            {__("Accent Color", "smart-faq-knowledge-base")}
          </p>

          <ColorPalette
            value={accentColor}

            onChange={(value) => {
              setAttributes({
                accentColor: value || "#176b78",
              });
            }}
          />

          <SelectControl
            label={__("Heading Size", "smart-faq-knowledge-base")}

            value={titleFontSize}

            options={[
              {
                label: __("Small", "smart-faq-knowledge-base"),
                value: "small",
              },

              {
                label: __("Medium", "smart-faq-knowledge-base"),
                value: "medium",
              },

              {
                label: __("Large", "smart-faq-knowledge-base"),
                value: "large",
              },
            ]}

            onChange={(value) => {
              setAttributes({
                titleFontSize: value,
              });
            }}
          />
        </PanelBody>
      </InspectorControls>

      {/* =====================================
                LIVE EDITOR PREVIEW
            ====================================== */}

      <div {...blockProps}>
        <div className="sfkb-editor-preview-header">
          <strong>
            {__("Smart FAQ Knowledge Base", "smart-faq-knowledge-base")}
          </strong>

          <span>{__("Dynamic FAQ Block", "smart-faq-knowledge-base")}</span>
        </div>

        <ServerSideRender
          block={metadata.name}

          attributes={attributes}

          httpMethod="POST"
        />
      </div>
    </>
  );
}
