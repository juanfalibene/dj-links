(function (blocks, element, data) {
    var el = element.createElement;
    var useSelect = data.useSelect;

    blocks.registerBlockType('dj-links/show-meta', {
        title: 'DJ Show Metadata (Place & Date)',
        icon: 'location',
        category: 'theme',
        // Esto es clave: le dice a Gutenberg que este bloque necesita saber el ID del post actual dentro del Query Loop
        usesContext: ['postId', 'postType'],

        edit: function (props) {
            var postId = props.context['postId'];
            var postType = props.context['postType'];

            // Usamos React Hooks nativos de WP para suscribirnos a los cambios de la base de datos en tiempo real
            var meta = useSelect(function (select) {
                if (!postId) {
                    return null;
                }
                return select('core').getEditedEntityRecord('postType', postType, postId)?.meta;
            }, [postId, postType]);

            // Si no estamos dentro de un Query Loop todavía, mostrar un estado amigable
            if (!postId) {
                return el(
                    'div',
                    { style: { padding: '10px', border: '1px dashed #ccc', color: '#666', fontSize: '13px' } },
                    'DJ Show Meta: [Muestra el lugar y fecha dentro del bucle]'
                );
            }

            var place = meta && meta['show_place'] ? meta['show_place'] : 'Barcelona';
            var date = meta && meta['show_date'] ? meta['show_date'] : '2026-06-12';

            // Formatear fecha rápida para el editor (YYYY-MM-DD -> DD.MM.YY)
            var formattedDate = date;
            if (date && date.includes('-')) {
                var parts = date.split('-');
                if (parts.length === 3) {
                    formattedDate = parts[2] + '.' + parts[1] + '.' + parts[0].substring(2);
                }
            }

            // Renderizado en React para el panel de administración
            return el(
                'div',
                { className: 'djsm-card-meta-editor', style: { color: '#8a8a8f', fontSize: '14px', marginBottom: '12px' } },
                el('span', null, place),
                el('span', { style: { margin: '0 6px' } }, '—'),
                el('span', null, formattedDate)
            );
        },

        save: function () {
            // Como es un bloque dinámico renderizado por PHP, devolvemos null en JS
            return null;
        },
    });
})(window.wp.blocks, window.wp.element, window.wp.data);