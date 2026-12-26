import { Node, mergeAttributes } from '@tiptap/core';
import { NodeViewWrapper, ReactNodeViewRenderer } from '@tiptap/react';
import type { ReactNodeViewProps } from '@tiptap/react';
import { useLayoutEffect, useRef, useState, type MouseEvent, type ReactNode } from 'react';
import { leaveList } from './editorCommands';
import { frameClasses } from './frameClasses';
import { Icon } from './Icon';
import { useMediaUrl, useProductCard, useProductName } from './mediaCache';

function BlockChrome({
  selected,
  label,
  frame,
  children,
}: {
  selected: boolean;
  label: string;
  frame: unknown;
  children: ReactNode;
}) {
  return (
    <NodeViewWrapper
      className={`studio-node ${frameClasses(frame)} ${selected ? 'is-selected' : ''}`}
      data-type={label}
    >
      <p className="studio-node__label">{label}</p>
      {children}
    </NodeViewWrapper>
  );
}

function splitParagraphs(body: string): string[] {
  return body
    .split(/\n\s*\n/)
    .map((paragraph) => paragraph.trim())
    .filter((paragraph) => paragraph !== '');
}

function SplitView({ node, selected }: ReactNodeViewProps) {
  const heading = String(node.attrs.heading ?? '');
  const paragraphs = splitParagraphs(String(node.attrs.body ?? ''));
  const imageLeft = String(node.attrs.layout ?? 'image-right') === 'image-left';
  const mediaId = Number(node.attrs.mediaId ?? 0);
  const alt = String(node.attrs.alt ?? '');
  const decorative = Boolean(node.attrs.decorative);
  const caption = String(node.attrs.caption ?? '');
  const previewUrl = typeof node.attrs.previewUrl === 'string' ? node.attrs.previewUrl : '';
  const url = useMediaUrl(mediaId) ?? (previewUrl !== '' ? previewUrl : null);

  return (
    <BlockChrome selected={selected} label="Text and image" frame={node.attrs.frame}>
      <section className={`rich-split ${imageLeft ? 'is-image-left' : 'is-image-right'}`}>
        <div className="rich-split__copy">
          {heading !== '' ? <h3>{heading}</h3> : null}
          {paragraphs.map((paragraph, index) => (
            <p key={index}>{paragraph}</p>
          ))}
          {heading === '' && paragraphs.length === 0 ? (
            <p className="studio-node__empty">Add a heading and paragraphs in the Block settings.</p>
          ) : null}
        </div>
        <figure className="rich-split__media">
          {url ? (
            <img src={url} alt={decorative ? '' : alt} />
          ) : (
            <p className="studio-node__empty">
              {mediaId > 0 ? 'The image is saved, but its preview URL is missing. Upload it again.' : 'Upload an image in the Block settings.'}
            </p>
          )}
          {caption !== '' ? <figcaption>{caption}</figcaption> : null}
          {url && !decorative && alt === '' ? (
            <figcaption className="studio-node__empty">Add alt text, or mark the image decorative.</figcaption>
          ) : null}
        </figure>
      </section>
    </BlockChrome>
  );
}

function ImageView({ node, selected }: ReactNodeViewProps) {
  const mediaId = Number(node.attrs.mediaId ?? 0);
  const alt = String(node.attrs.alt ?? '');
  const decorative = Boolean(node.attrs.decorative);
  const caption = String(node.attrs.caption ?? '');
  const previewUrl = typeof node.attrs.previewUrl === 'string' ? node.attrs.previewUrl : '';
  const url = useMediaUrl(mediaId) ?? (previewUrl !== '' ? previewUrl : null);

  return (
    <BlockChrome selected={selected} label="Image" frame={node.attrs.frame}>
      {url ? (
        <figure>
          <img src={url} alt={decorative ? '' : alt} />
          {caption !== '' ? <figcaption>{caption}</figcaption> : null}
          {!decorative && alt === '' ? (
            <figcaption className="studio-node__empty">Add alt text, or mark the image decorative.</figcaption>
          ) : null}
        </figure>
      ) : (
        <p className="studio-node__empty">
          {mediaId > 0 ? 'The image is saved, but its preview URL is missing. Upload it again.' : 'Upload an image in the Block settings.'}
        </p>
      )}
    </BlockChrome>
  );
}

function ProductView({ node, selected }: ReactNodeViewProps) {
  const productId = Number(node.attrs.productId ?? 0);
  const presentation = (node.attrs.presentation ?? {}) as Record<string, unknown>;
  const layout = String(presentation.layout ?? 'image-left');
  const eyebrow = String(node.attrs.editorial?.eyebrow ?? 'Product Spotlight');
  const summary = String(node.attrs.editorial?.summary ?? '');
  const showPrice = presentation.showPrice !== false;
  const showAvailability = presentation.showAvailability !== false;
  const ctaLabel = String(presentation.ctaLabel ?? 'View Product');
  const name = useProductName(productId);
  const card = useProductCard(productId);
  const stacked = layout === 'stacked';
  const imageRight = layout === 'image-right';

  return (
    <BlockChrome selected={selected} label="Product Spotlight" frame={node.attrs.frame}>
      <aside className={`rich-stone ${stacked ? 'is-stacked' : imageRight ? 'is-image-right' : 'is-image-left'}`}>
        {productId > 0 && card?.imageUrl ? <img src={card.imageUrl} alt="" /> : null}
        <div>
          <p className="eyebrow">{eyebrow}</p>
          {productId > 0 ? (
            <h2>{card?.name || name || `Product #${productId}`}</h2>
          ) : (
            <p className="studio-node__empty">Choose a product in the Block settings.</p>
          )}
          {productId > 0 && card && !card.visible ? (
            <p className="studio-node__empty">{card.reason || 'This product is not currently available.'}</p>
          ) : null}
          {productId > 0 && card?.visible && showPrice && card.price ? <p>{card.price}</p> : null}
          {summary !== '' ? <p>{summary}</p> : null}
          {productId > 0 && card?.visible && showAvailability ? (
            <p>{card.available ? 'Available' : 'Currently unavailable'}</p>
          ) : null}
          {productId > 0 && card?.visible && card.health !== 'blocked' ? (
            <span className="ris-button">{ctaLabel}</span>
          ) : null}
        </div>
      </aside>
    </BlockChrome>
  );
}

function WorkshopView({ node, selected }: ReactNodeViewProps) {
  const title = String(node.attrs.title ?? '');
  const body = String(node.attrs.body ?? '');
  const stage = String(node.attrs.processStage ?? '');
  const mediaIds = Array.isArray(node.attrs.mediaIds)
    ? (node.attrs.mediaIds as unknown[]).map((id) => Number(id)).filter((id) => id > 0)
    : [];

  return (
    <BlockChrome selected={selected} label="Workshop Story" frame={node.attrs.frame}>
      <section className="rich-quarry">
        {stage !== '' ? <p className="eyebrow">{stage.charAt(0).toUpperCase() + stage.slice(1)}</p> : null}
        <h2>{title || 'Untitled workshop story'}</h2>
        <p>{body || 'Add the process story in the Block settings.'}</p>
        {mediaIds.map((id) => (
          <WorkshopPhoto key={id} mediaId={id} />
        ))}
      </section>
    </BlockChrome>
  );
}

function WorkshopPhoto({ mediaId }: { mediaId: number }) {
  const url = useMediaUrl(mediaId);

  if (!url) {
    return null;
  }

  return <img src={url} alt="" />;
}

type GalleryItem = {
  mediaId?: number | null;
  alt?: string;
  caption?: string | null;
  decorative?: boolean;
};

function galleryName(item: GalleryItem): string {
  if (item.decorative) {
    return '';
  }
  const caption = String(item.caption ?? '').trim();
  if (caption !== '') {
    return caption;
  }

  return String(item.alt ?? '').trim();
}

function GalleryView({ node, selected }: ReactNodeViewProps) {
  const mode = String(node.attrs.mode ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
  const heading = String(node.attrs.heading ?? '').trim();
  const items = Array.isArray(node.attrs.items) ? (node.attrs.items as GalleryItem[]) : [];
  let density = 'is-pair';
  if (items.length >= 5) {
    density = 'is-many';
  } else if (items.length <= 1) {
    density = 'is-single';
  }
  const trackRef = useRef<HTMLDivElement>(null);
  const [atStart, setAtStart] = useState(true);
  const [atEnd, setAtEnd] = useState(false);

  const sync = () => {
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const max = track.scrollWidth - track.clientWidth;
    setAtStart(track.scrollLeft <= 1);
    setAtEnd(track.scrollLeft >= max - 1);
  };

  useLayoutEffect(() => {
    sync();
  }, [items.length, mode, heading]);

  const scrollByCard = (direction: number) => {
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const card = track.querySelector<HTMLElement>('.rich-gallery__card');
    const width = (card?.getBoundingClientRect().width ?? track.clientWidth) + 16;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    track.scrollBy({ left: direction * width, behavior: reduce ? 'auto' : 'smooth' });
  };

  const hold = (event: MouseEvent<HTMLButtonElement>) => {
    event.preventDefault();
    event.stopPropagation();
  };

  return (
    <BlockChrome selected={selected} label="Gallery" frame={node.attrs.frame}>
      <section className={`rich-gallery is-${mode} ${density}`}>
        {heading !== '' || (mode === 'carousel' && items.length > 0) ? (
          <header className="rich-gallery__bar">
            {heading !== '' ? <h2 className="rich-gallery__title">{heading}</h2> : null}
            {mode === 'carousel' && items.length > 0 ? (
              <div className="rich-gallery__controls">
                <button
                  type="button"
                  className="rich-gallery__control"
                  aria-label="Previous photographs"
                  disabled={atStart}
                  onMouseDown={hold}
                  onClick={() => scrollByCard(-1)}
                >
                  <Icon name="arrow-left" size={16} />
                </button>
                <button
                  type="button"
                  className="rich-gallery__control"
                  aria-label="Next photographs"
                  disabled={atEnd}
                  onMouseDown={hold}
                  onClick={() => scrollByCard(1)}
                >
                  <Icon name="arrow-right" size={16} />
                </button>
              </div>
            ) : null}
          </header>
        ) : null}
        {items.length === 0 ? (
          <p className="rich-gallery__empty">Add photographs</p>
        ) : (
          <div className="rich-gallery__track" ref={trackRef} tabIndex={0} onScroll={sync}>
            {items.map((item, index) => (
              <GalleryPhoto key={`${item.mediaId ?? 'empty'}-${index}`} item={item} />
            ))}
          </div>
        )}
      </section>
    </BlockChrome>
  );
}

function GalleryPhoto({ item }: { item: GalleryItem }) {
  const mediaId = Number(item.mediaId ?? 0);
  const url = useMediaUrl(mediaId);
  const name = galleryName(item);
  const alt = item.decorative ? '' : String(item.alt ?? '').trim() || name;

  return (
    <figure className="rich-gallery__card">
      {mediaId > 0 && url ? (
        <img src={url} alt={alt} />
      ) : (
        <span className="rich-gallery-empty">A photograph in this gallery is missing.</span>
      )}
      {name !== '' ? <figcaption>{name}</figcaption> : null}
    </figure>
  );
}

type TableRow = {
  label?: string;
  value?: string;
};

function TableView({ node, selected }: ReactNodeViewProps) {
  const heading = String(node.attrs.heading ?? '').trim();
  const rows = Array.isArray(node.attrs.rows) ? (node.attrs.rows as TableRow[]) : [];
  const visible = rows.filter((row) => String(row.label ?? '').trim() !== '' || String(row.value ?? '').trim() !== '');

  return (
    <BlockChrome selected={selected} label="Table" frame={node.attrs.frame}>
      <section className="rich-spec">
        {heading !== '' ? <h2 className="rich-spec__title">{heading}</h2> : null}
        {visible.length === 0 ? (
          <p className="rich-spec__empty">Add a key and a value for each row in the Block settings.</p>
        ) : (
          <table>
            <tbody>
              {visible.map((row, index) => (
                <tr key={`${String(row.label ?? '')}-${index}`}>
                  <th scope="row">{String(row.label ?? '')}</th>
                  <td>{String(row.value ?? '')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </section>
    </BlockChrome>
  );
}

function CtaView({ node, selected }: ReactNodeViewProps) {
  const title = String(node.attrs.title ?? '');
  const body = String(node.attrs.body ?? '');
  const buttonText = String(node.attrs.buttonText ?? '');

  return (
    <BlockChrome selected={selected} label="Call to Action" frame={node.attrs.frame}>
      <aside className="rich-cta">
        <h2>{title || 'CTA heading'}</h2>
        {body !== '' ? <p>{body}</p> : null}
        {buttonText !== '' ? <span className="ris-button">{buttonText}</span> : <p className="studio-node__empty">Add a button label and link in the Block settings.</p>}
      </aside>
    </BlockChrome>
  );
}

function VideoView({ node, selected }: ReactNodeViewProps) {
  const url = String(node.attrs.url ?? '').trim();
  const title = String(node.attrs.title ?? '').trim();
  const caption = String(node.attrs.caption ?? '').trim();

  return (
    <BlockChrome selected={selected} label="Video" frame={node.attrs.frame}>
      <figure className="rich-video">
        <div className="studio-video">
          <Icon name="play" size={28} />
          <span>{url === '' ? 'Paste a YouTube or Vimeo address in the Block settings.' : title || url}</span>
        </div>
        {caption !== '' ? <figcaption>{caption}</figcaption> : null}
      </figure>
    </BlockChrome>
  );
}

export const StudioListItem = Node.create({
  name: 'listItem',
  content: 'inline*',
  defining: true,
  parseHTML() {
    return [{ tag: 'li' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['li', mergeAttributes(HTMLAttributes), 0];
  },
});

export const StudioList = Node.create({
  name: 'list',
  group: 'block',
  content: 'listItem+',
  defining: true,
  addAttributes() {
    return {
      style: {
        default: 'bullet',
        parseHTML: (element: HTMLElement) => (element.tagName === 'OL' ? 'numbered' : 'bullet'),
        rendered: false,
      },
    };
  },
  parseHTML() {
    return [{ tag: 'ul' }, { tag: 'ol' }];
  },
  renderHTML({ node, HTMLAttributes }) {
    return [node.attrs.style === 'numbered' ? 'ol' : 'ul', mergeAttributes(HTMLAttributes, { class: 'rich-list' }), 0];
  },
  addKeyboardShortcuts() {
    return {
      Enter: ({ editor }) => {
        const { $from, empty } = editor.state.selection;
        if ($from.parent.type.name !== 'listItem') {
          return false;
        }

        return empty && $from.parent.content.size === 0 ? leaveList(editor) : editor.commands.splitBlock();
      },
      Backspace: ({ editor }) => {
        const { $from, empty } = editor.state.selection;
        if (!empty || $from.parent.type.name !== 'listItem' || $from.parentOffset !== 0 || $from.index(1) !== 0) {
          return false;
        }

        return leaveList(editor);
      },
    };
  },
});

export const StudioQuote = Node.create({
  name: 'quote',
  group: 'block',
  content: 'inline*',
  defining: true,
  addAttributes() {
    return {
      source: {
        default: null,
        renderHTML: (attributes: { source?: string | null }) => (attributes.source ? { 'data-source': attributes.source } : {}),
      },
    };
  },
  parseHTML() {
    return [{ tag: 'blockquote' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['blockquote', mergeAttributes(HTMLAttributes, { class: 'rich-quote' }), 0];
  },
});

export const StudioVideo = Node.create({
  name: 'video',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      url: { default: '' },
      title: { default: '' },
      caption: { default: null },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-video]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-video': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(VideoView);
  },
});

export const SplitSection = Node.create({
  name: 'splitSection',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      heading: { default: '' },
      body: { default: '' },
      mediaId: { default: null },
      alt: { default: '' },
      decorative: { default: false },
      caption: { default: null },
      layout: { default: 'image-right' },
      previewUrl: { default: null },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-split]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-split': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(SplitView);
  },
});

export const StudioImage = Node.create({
  name: 'image',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      mediaId: { default: null },
      alt: { default: '' },
      decorative: { default: false },
      caption: { default: null },
      credit: { default: null },
      layout: { default: 'wide' },
      alignment: { default: 'center' },
      previewUrl: { default: null },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-image]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-image': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(ImageView);
  },
});

export const ProductSpotlight = Node.create({
  name: 'productSpotlight',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      productId: { default: null },
      variantId: { default: null },
      mediaId: { default: null },
      presentation: {
        default: {
          layout: 'image-left',
          imageRatio: '4:3',
          showPrice: true,
          showAvailability: true,
          ctaLabel: 'View Product',
        },
      },
      editorial: {
        default: { eyebrow: 'Product Spotlight', summary: '' },
      },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-product-spotlight]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-product-spotlight': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(ProductView);
  },
});

export const WorkshopStory = Node.create({
  name: 'workshopStory',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      title: { default: '' },
      processStage: { default: '' },
      body: { default: '' },
      mediaIds: { default: [] },
      productIds: { default: [] },
      caption: { default: null },
      credit: { default: null },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-workshop-story]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-workshop-story': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(WorkshopView);
  },
});

export const StudioCta = Node.create({
  name: 'cta',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      title: { default: '' },
      body: { default: '' },
      buttonText: { default: '' },
      buttonUrl: { default: null },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-cta]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-cta': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(CtaView);
  },
});

export const StudioTable = Node.create({
  name: 'table',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 1 },
      heading: { default: '' },
      rows: { default: [] },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-table]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-table': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(TableView);
  },
});

export const StudioGallery = Node.create({
  name: 'gallery',
  group: 'block',
  atom: true,
  selectable: true,
  addAttributes() {
    return {
      nodeVersion: { default: 3 },
      heading: { default: '' },
      mode: { default: 'carousel' },
      items: { default: [] },
    };
  },
  parseHTML() {
    return [{ tag: 'div[data-studio-gallery]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ['div', mergeAttributes(HTMLAttributes, { 'data-studio-gallery': '' })];
  },
  addNodeView() {
    return ReactNodeViewRenderer(GalleryView);
  },
});
