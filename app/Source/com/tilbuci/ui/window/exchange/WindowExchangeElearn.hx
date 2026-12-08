/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

 package com.tilbuci.ui.window.exchange;

/** OPENFL **/
import com.tilbuci.ui.base.InterfaceFactory;
import com.tilbuci.statictools.StringStatic;
import com.tilbuci.data.GlobalPlayer;
import openfl.events.Event;
import openfl.display.Stage;

/** FEATHERS UI **/
import feathers.controls.Label;
import feathers.events.TriggerEvent;
import feathers.core.PopUpManager;

/** TILBUCI **/
import com.tilbuci.data.DataLoader;
import com.tilbuci.ui.window.PopupWindow;
import com.tilbuci.data.Global;

class WindowExchangeElearn extends PopupWindow {

    /**
        Constructor.
        @param  ac  the menu action mehtod
    **/
    public function new(ac:Dynamic) {
        // creating window
        super(ac, Global.ln.get('window-exchelearn-title'), 1000, InterfaceFactory.pickValue(220, 240), false, true, true);
    }

    /**
        Drawing the interface.
    **/
    override public function startInterface(evt:Event = null):Void {
        // creating columns
        this.addForm(Global.ln.get('window-exchelearn-title'), this.ui.forge('pwa', [
            { tp: 'Label', id: 'about', tx: Global.ln.get('window-exchelearn-about'), vr: '' }, 
            { tp: 'Label', id: 'platform', tx: Global.ln.get('window-exchelearn-platform'), vr: '' }, 
            { tp: 'Select', id: 'platform', vl: [
                { text: Global.ln.get('window-exchelearn-scorm2004'), value: 'scorm2004' }, 
                { text: Global.ln.get('window-exchelearn-cmi5'), value: 'cmi5' }, 
                { text: Global.ln.get('window-exchelearn-scorm12'), value: 'scorm12' }, 
            ], sl: 'scorm2004' }, 
            { tp: 'Spacer', id: 'export', ht: 20 }, 
            { tp: 'Button', id: 'export', tx: Global.ln.get('window-exchelearn-button'), ac: this.onExport }
        ]));
        this.ui.labels['about'].wordWrap = true;
        super.startInterface();
    }

    /**
        Window action to run on display.
    **/
    override public function acStart():Void {
        this.ui.setSelectValue('platform', 'scorm2004');
    }

    /**
        Start movie export.
    **/
    private function onExport(evt:TriggerEvent):Void {
        Global.ws.send('Movie/ExportElearn', [
            'movie' => GlobalPlayer.movie.mvId, 
            'platform' => this.ui.selects['platform'].selectedItem.value
        ], onExportReturn);
    }

    /**
        Movie export return.
    **/
    private function onExportReturn(ok:Bool, ld:DataLoader):Void {
        if (!ok) {
            this.ui.createWarning(Global.ln.get('window-exchelearn-title'), Global.ln.get('window-exchelearn-error'), 300, 180, this.stage);
        } else if (ld.map['e'] != 0) {
            this.ui.createWarning(Global.ln.get('window-exchelearn-title'), Global.ln.get('window-exchelearn-error'), 300, 180, this.stage);
        } else {
            this.ui.createWarning(Global.ln.get('window-exchelearn-title'), Global.ln.get('window-exchelearn-ok'), 320, 200, this.stage);
            Global.ws.download([
                'file' => 'elearn', 
                'movie' => GlobalPlayer.movie.mvId,  
            ]);
        }
    }

}