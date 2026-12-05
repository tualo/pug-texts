Ext.define('Tualo.pugtexts.lazy.Editor', {
    extend: 'Ext.tree.Panel',
    title: 'Pug-Texte',
    rootVisible: false,
    columns: [
        { xtype: 'treecolumn', text: 'Name', dataIndex: 'text', flex: 1 },
        { text: 'Textschlüssel', dataIndex: 'path', flex: 2, renderer: Ext.String.htmlEncode }
    ],

    initComponent: function () {
        const view = this;
        view.store = Ext.create('Ext.data.TreeStore', {
            fields: ['path', 'isText'],
            root: { expanded: true }
        });
        view.tbar = [{
            xtype: 'textfield',
            emptyText: 'Textschlüssel suchen',
            listeners: { change: function (field, value) { view.showPaths(value); } }
        }, {
            text: 'Neu',
            itemId: 'newText',
            disabled: true,
            handler: function () { view.openEditor(null); }
        }, {
            text: 'Aktualisieren',
            handler: function () { view.loadPaths(); }
        }];
        view.callParent(arguments);
        view.on('afterrender', view.loadPaths, view, { single: true });
        view.on('itemdblclick', function (tree, record) {
            if (record.get('isText')) {
                view.openEditor(record.get('path'));
            }
        });
    },

    request: async function (url, options) {
        const response = await fetch(url, options);
        if (response.status === 403) {
            throw new Error('Keine Berechtigung für Pug-Texte.');
        }
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.msg || 'Die Anfrage ist fehlgeschlagen.');
        }
        return data;
    },

    showError: function (error) {
        Ext.Msg.alert('Pug-Texte', Ext.String.htmlEncode(error.message));
    },

    loadPaths: async function () {
        try {
            const data = await this.request('./pugtexts/texts');
            if (!this.destroyed) {
                this.paths = data.paths;
                this.canWrite = data.canWrite;
                this.canAppend = data.canAppend;
                this.down('#newText').setDisabled(!this.canAppend);
                this.showPaths(this.down('textfield').getValue());
            }
        } catch (error) {
            this.showError(error);
        }
    },

    showPaths: function (query) {
        const search = (query || '').toLowerCase();
        const root = { children: [], expanded: true };
        const nodes = new Map();
        (this.paths || []).filter(path => path.toLowerCase().includes(search)).forEach(function (path) {
            let parent = root;
            let key = '';
            path.split('/').forEach(function (segment) {
                key = key ? key + '/' + segment : segment;
                if (!nodes.has(key)) {
                    const node = { text: segment, path: key, children: [], expanded: !!search, leaf: true };
                    nodes.set(key, node);
                    parent.children.push(node);
                    parent.leaf = false;
                }
                parent = nodes.get(key);
            });
            parent.isText = true;
        });
        this.getStore().setRoot(root);
    },

    openEditor: async function (path) {
        const view = this;
        try {
            const data = path ? await this.request('./pugtexts/texts?' + new URLSearchParams({ path: path })) : null;
            if (this.destroyed) {
                return;
            }
            const editable = path ? view.canWrite : view.canAppend;
            const form = Ext.create('Ext.form.Panel', {
                bodyPadding: 12,
                defaults: { anchor: '100%' },
                items: [{
                    xtype: 'textfield', fieldLabel: 'Schlüssel', name: 'path', allowBlank: false,
                    maxLength: 255, readOnly: !!path, value: path
                }, {
                    xtype: 'textareafield', fieldLabel: 'Text / Markdown', name: 'content', height: 220,
                    readOnly: !editable, value: data ? data.content : ''
                }]
            });
            const window = Ext.create('Ext.window.Window', {
                title: path ? 'Pug-Text' : 'Neuer Pug-Text',
                modal: true,
                width: 650,
                layout: 'fit',
                items: [form],
                buttons: [{
                    text: 'Speichern',
                    hidden: !editable,
                    handler: async function (button) {
                        if (!form.isValid()) {
                            return;
                        }
                        button.setDisabled(true);
                        try {
                            const values = form.getValues();
                            await view.request('./pugtexts/save', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ path: values.path, content: values.content, create: !path })
                            });
                            window.close();
                            view.loadPaths();
                        } catch (error) {
                            view.showError(error);
                        } finally {
                            if (!button.destroyed) {
                                button.setDisabled(false);
                            }
                        }
                    }
                }, {
                    text: 'Schließen',
                    handler: function () { window.close(); }
                }]
            });
            window.show();
        } catch (error) {
            this.showError(error);
        }
    }
});
