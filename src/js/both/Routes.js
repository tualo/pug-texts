Ext.Loader.setPath('Tualo.pugtexts.lazy', './jspugtexts');

Ext.define('Tualo.routes.PugTexts', {
    statics: {
        load: async function () {
            return [{ name: 'Pug-Texte', path: '#pugtexts' }];
        }
    },
    url: 'pugtexts',
    handler: {
        action: function () {
            Ext.getApplication().addView('Tualo.pugtexts.lazy.Editor');
        },
        before: function (action) {
            action.resume();
        }
    }
});
